<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\SaveCommercialPublication;
use App\Actions\Catalog\ServeStoredImage;
use App\Enums\PublicationStatus;
use App\Http\Requests\Admin\CommercialPublicationRequest;
use App\Models\CommercialPublication;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommercialPublicationController
{
    public function index(): Response
    {
        return Inertia::render('admin/publications/index', [
            'publications' => CommercialPublication::query()->orderBy('position')->orderBy('id')->paginate(15)
                ->through(fn (CommercialPublication $publication): array => [
                    ...$this->fields($publication),
                    'visibility' => match (true) {
                        $publication->status !== PublicationStatus::Published => $publication->status->value,
                        $publication->starts_at?->isFuture() === true => 'scheduled',
                        $publication->ends_at !== null && $publication->ends_at->lessThanOrEqualTo(now()) => 'expired',
                        default => 'visible',
                    },
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/publications/form', ['publication' => null]);
    }

    public function store(CommercialPublicationRequest $request, SaveCommercialPublication $save): RedirectResponse
    {
        $save->handle(null, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Publicación creada.']);

        return to_route('admin.publications.index');
    }

    public function edit(CommercialPublication $publication): Response
    {
        return Inertia::render('admin/publications/form', ['publication' => $this->fields($publication)]);
    }

    public function update(CommercialPublicationRequest $request, CommercialPublication $publication, SaveCommercialPublication $save): RedirectResponse
    {
        $save->handle($publication, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Publicación actualizada.']);

        return to_route('admin.publications.index');
    }

    public function destroy(CommercialPublication $publication, SaveCommercialPublication $save): RedirectResponse
    {
        $save->remove($publication);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Publicación eliminada.']);

        return to_route('admin.publications.index');
    }

    public function image(CommercialPublication $publication): StreamedResponse
    {
        return ServeStoredImage::response('publications', $publication->image_path);
    }

    /** @return array<string, mixed> */
    private function fields(CommercialPublication $publication): array
    {
        return [
            ...$publication->only(['id', 'title', 'description', 'link_url', 'image_alt', 'position']),
            'type' => $publication->type->value,
            'status' => $publication->status->value,
            'image_url' => $publication->image_path !== null
                ? route('admin.publications.image', ['publication' => $publication, 'v' => hash('sha256', $publication->image_path)], absolute: false)
                : null,
            'starts_at' => $publication->starts_at?->setTimezone(SaveCommercialPublication::EDITOR_TIMEZONE)->format('Y-m-d\TH:i'),
            'ends_at' => $publication->ends_at?->setTimezone(SaveCommercialPublication::EDITOR_TIMEZONE)->format('Y-m-d\TH:i'),
        ];
    }
}
