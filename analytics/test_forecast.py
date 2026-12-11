import unittest

import pandas as pd

from forecast import MODELS, evaluate_holdout, evaluate_models, forecast, history, train_series


class ForecastTest(unittest.TestCase):
    def test_sparse_and_short_series_remain_insufficient(self):
        cutoff = pd.Timestamp("2026-12-10")
        result, model = train_series({
            "scope": "product", "entity_id": 1, "records": [{"date": "2026-11-01", "value": 8}]
        }, cutoff)
        self.assertEqual(result["status"], "insufficient")
        self.assertEqual(result["future"], [])
        self.assertIsNone(model)

    def test_history_fills_missing_days_without_reading_future(self):
        series = history([
            {"date": "2026-12-01", "value": 8}, {"date": "2026-12-03", "value": 8},
            {"date": "2026-12-09", "value": 999},
        ], pd.Timestamp("2026-12-04"))
        self.assertEqual(series.tolist(), [8.0, 0.0, 8.0, 0.0])

    def test_weekly_pattern_compares_models_on_disjoint_chronological_windows(self):
        dates = pd.date_range("2026-05-01", periods=180, freq="D")
        values = [date.day_of_week + 1 for date in dates]
        selected, scores, windows, final_window = evaluate_models(dates, values)
        self.assertEqual(selected, "weekly_naive")
        self.assertEqual([score["name"] for score in scores], list(MODELS))
        self.assertEqual(scores[0]["mae"], 0)
        for window in windows:
            self.assertLess(window["train_end"], window["from"])
        self.assertLess(windows[0]["to"], windows[1]["from"])
        holdout = evaluate_holdout(selected, dates, values, final_window)
        self.assertLess(windows[1]["to"], holdout["from"])
        self.assertEqual(holdout["model"]["rmse"], 0)

        recent_change = values[:final_window[0]] + [800] * 30
        rescored = evaluate_models(dates, recent_change)
        self.assertEqual(rescored, (selected, scores, windows, final_window))
        self.assertGreater(evaluate_holdout(selected, dates, recent_change, final_window)["model"]["mae"], 0)

    def test_recursive_predictions_repeat_known_week_without_future_values(self):
        dates = pd.date_range("2026-12-11", periods=30, freq="D")
        values = list(range(1, 8))
        self.assertEqual(forecast(None, values, dates)[:14], values + values)


if __name__ == "__main__":
    unittest.main()
