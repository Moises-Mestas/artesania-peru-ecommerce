"""Daily, recursive forecasts for an isolated Laravel training run."""

import argparse
import json
import math
from pathlib import Path

import joblib
import pandas as pd
from sklearn.ensemble import RandomForestRegressor
from sklearn.linear_model import Ridge
from sklearn.metrics import mean_absolute_error, root_mean_squared_error
from sklearn.pipeline import make_pipeline
from sklearn.preprocessing import StandardScaler

HORIZONS = (7, 15, 30)
MAX_HORIZON = max(HORIZONS)
FOLDS = 3
MIN_DAYS = 150
MIN_ACTIVITY = 20
LAGS = (1, 7, 14, 28)
MODELS = ("weekly_naive", "ridge", "random_forest")


def features(day, previous):
    angle = 2 * math.pi * day.day_of_week / 7
    return [
        math.sin(angle), math.cos(angle), day.toordinal(),
        *(previous[-lag] for lag in LAGS),
        sum(previous[-7:]) / 7, sum(previous[-28:]) / 28,
    ]


def fit_model(name, dates, values):
    if name == "weekly_naive":
        return None

    estimator = (
        make_pipeline(StandardScaler(), Ridge(alpha=2.0))
        if name == "ridge"
        else RandomForestRegressor(
            n_estimators=64, max_depth=8, min_samples_leaf=3, random_state=42, n_jobs=1
        )
    )
    offset = max(LAGS)
    samples = [features(dates[i], values[i - offset:i]) for i in range(offset, len(values))]
    return estimator.fit(samples, values[offset:])


def forecast(model, history, dates):
    """Each future step uses completed history and earlier predictions only."""
    previous = list(history[-max(LAGS):])
    predictions = []
    for day in dates:
        value = previous[-7] if model is None else float(model.predict([features(day, previous)])[0])
        value = max(0.0, value)
        predictions.append(value)
        previous.append(value)
    return predictions


def evaluate_models(dates, values):
    first_origin = len(values) - FOLDS * MAX_HORIZON
    windows = [
        (origin, origin + MAX_HORIZON)
        for origin in range(first_origin, len(values), MAX_HORIZON)
    ]
    selection_windows, final_window = windows[:-1], windows[-1]
    metrics = []
    for name in MODELS:
        truth, predicted = [], []
        for start, end in selection_windows:
            estimator = fit_model(name, dates[:start], values[:start])
            predicted.extend(forecast(estimator, values[:start], dates[start:end]))
            truth.extend(values[start:end])
        metrics.append({
            "name": name,
            "mae": float(mean_absolute_error(truth, predicted)),
            "rmse": float(root_mean_squared_error(truth, predicted)),
        })
    selected = min(metrics, key=lambda item: (item["mae"], item["rmse"]))["name"]
    return selected, metrics, [
        {"train_end": dates[start - 1].date().isoformat(),
         "from": dates[start].date().isoformat(), "to": dates[end - 1].date().isoformat()}
        for start, end in selection_windows
    ], final_window


def evaluate_holdout(name, dates, values, final_window):
    """Estimate the selected model and weekly baseline on unseen actuals."""
    start, end = final_window
    observations = values[start:end]
    comparison = {}
    for candidate in {name, "weekly_naive"}:
        estimator = fit_model(candidate, dates[:start], values[:start])
        predictions = forecast(estimator, values[:start], dates[start:end])
        comparison[candidate] = {
            "name": candidate,
            "mae": round(float(mean_absolute_error(observations, predictions)), 4),
            "rmse": round(float(root_mean_squared_error(observations, predictions)), 4),
        }
    return {
        "train_end": dates[start - 1].date().isoformat(),
        "from": dates[start].date().isoformat(),
        "to": dates[end - 1].date().isoformat(),
        "model": comparison[name],
        "baseline": comparison["weekly_naive"],
    }


def history(records, cutoff):
    if not records:
        return pd.Series(dtype="float64")
    frame = pd.DataFrame.from_records(records).astype({"value": "float64"})
    frame["date"] = pd.to_datetime(frame["date"], format="%Y-%m-%d", errors="raise")
    observed = frame.loc[frame["date"] <= cutoff].groupby("date")["value"].sum()
    if observed.empty:
        return observed
    days = pd.date_range(observed.index.min(), cutoff, freq="D")
    return observed.reindex(days, fill_value=0.0)


def points(dates, values):
    return [{"date": day.date().isoformat(), "value": round(float(value), 4)}
            for day, value in zip(dates, values)]


def trend(y):
    previous = sum(y[-56:-28])
    recent = sum(y[-28:])
    if not previous:
        return {"direction": "emerging" if recent else "stable", "change": None,
                "recent": round(recent, 2), "previous": 0}
    change = (recent / previous - 1) * 100
    direction = "rising" if change >= 10 else ("falling" if change <= -10 else "stable")
    return {"direction": direction, "change": round(change, 1),
            "recent": round(recent, 2), "previous": round(previous, 2)}


def train_series(item, cutoff):
    series = history(item["records"], cutoff)
    result = {
        "scope": item["scope"], "entity_id": item["entity_id"], "status": "insufficient",
        "history_days": len(series), "activity_days": int(series.gt(0).sum()),
        "history": points(series.index[-60:], series.iloc[-60:]),
        "future": [], "horizons": {}, "metrics": [], "windows": [], "trend": None,
        "model": None,
    }
    if len(series) < MIN_DAYS or result["activity_days"] < MIN_ACTIVITY:
        return result, None

    dates, values = series.index, series.tolist()
    name, metrics, windows, final_window = evaluate_models(dates, values)
    holdout = evaluate_holdout(name, dates, values, final_window)
    fitted = fit_model(name, dates, values)
    future_days = pd.date_range(cutoff + pd.Timedelta(days=1), periods=MAX_HORIZON)
    predictions = forecast(fitted, values, future_days)
    result.update(
        status="ready", model=name,
        metrics=[{"name": m["name"], "mae": round(m["mae"], 4), "rmse": round(m["rmse"], 4)}
                 for m in metrics],
        windows=windows, holdout=holdout, trend=trend(values),
        future=points(future_days, predictions),
        horizons={str(h): round(sum(predictions[:h]), 4) for h in HORIZONS},
    )
    return result, {"name": name, "estimator": fitted, "last_values": values[-max(LAGS):]}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    for argument in ("input", "output", "models"):
        parser.add_argument("--" + argument, type=Path, required=True)
    args = parser.parse_args()
    dataset = json.loads(args.input.read_text(encoding="utf-8"))
    cutoff = pd.Timestamp(dataset["as_of"])
    result, models = [], {}
    for item in dataset["series"]:
        summary, model = train_series(item, cutoff)
        result.append(summary)
        if model is not None:
            models[(item["scope"], item["entity_id"])] = model

    if models:
        joblib.dump({"as_of": dataset["as_of"], "source": dataset["source"], "models": models},
                    args.models, compress=3)
    args.output.write_text(json.dumps({
        "as_of": dataset["as_of"], "source": dataset["source"],
        "min_days": MIN_DAYS, "min_activity": MIN_ACTIVITY, "series": result,
    }, ensure_ascii=False, allow_nan=False, separators=(",", ":")), encoding="utf-8")


if __name__ == "__main__":
    main()
