<?php

declare(strict_types=1);

namespace App\Plugins\AttachmentPlugin\Components;

use App\Plugins\AttachmentPlugin\Entities\Attachment;
use App\Plugins\AttachmentPlugin\Services\AttachmentService;
use App\View\Components\AbstractComponent;
use App\View\ResponsivePicture;

class AttachmentDisplayComponent extends AbstractComponent
{
    private AttachmentService $service;

    public function __construct(?AttachmentService $service = null)
    {
        $this->service = $service ?? new AttachmentService();
    }

    public function getName(): string
    {
        return 'attachment_display';
    }

    public function getCategory(): string
    {
        return 'post';
    }

    public function getIcon(): string
    {
        return 'fa-paperclip';
    }

    public function getDefaultProps(): array
    {
        return ['post_id' => 0, 'thread_id' => 0];
    }

    public function getEditableProps(): array
    {
        return [];
    }

    public function render(array $props = [], array $slots = []): string
    {
        if (!\App\Plugins\AttachmentPlugin\AttachmentPlugin::isAttached()) {
            return '';
        }

        $postId = (int)($props['post_id'] ?? 0);
        $threadId = (int)($props['thread_id'] ?? 0);

        $attachments = [];
        if ($postId > 0) {
            $attachments = $this->service->getAttachmentsForPost($postId);
        } elseif ($threadId > 0) {
            $attachments = $this->service->getAttachmentsForThread($threadId);
        }

        if (empty($attachments)) {
            return '';
        }

        $title = htmlspecialchars(__('plugins.attachment.attached_files'), ENT_QUOTES, 'UTF-8');
        $downloadsLabel = htmlspecialchars(__('plugins.attachment.downloads'), ENT_QUOTES, 'UTF-8');

        $html = "<div class='post-attachments-block mt-4 pt-3 border-t border-dark-border/60 space-y-2'>";
        $html .= "<div class='text-xs font-bold text-dark-muted flex items-center gap-1.5'><i class='fa-solid fa-paperclip text-brand-400'></i><span>{$title}</span></div>";
        $html .= "<div class='grid grid-cols-1 sm:grid-cols-2 gap-2'>";

        foreach ($attachments as $att) {
            if ($att instanceof Attachment && $att->id !== null) {
                $fileName = htmlspecialchars($att->file_name, ENT_QUOTES, 'UTF-8');
                $sizeKb = round($att->file_size / 1024, 1);
                $downCount = (int)$att->download_count;
                $downUrl = route('api.attachments.download', ['id' => $att->id]);

                if (str_starts_with($att->mime_type, 'image/')) {
                    $fallback = '/attachments/' . (int)$att->id . '/image/original';
                    $html .= ResponsivePicture::render($fallback, $this->service->getImageUrls($att), $att->file_name, 'w-full max-h-80 object-contain rounded-xl border border-dark-border/60');
                }

                $html .= "<a href='{$downUrl}' class='flex items-center justify-between p-2.5 rounded-xl bg-dark-bg/80 hover:bg-dark-bg border border-dark-border/60 hover:border-brand-500/50 transition-all text-xs no-underline group shadow-sm'>";
                $html .= "<div class='flex items-center gap-2 truncate'>";
                $html .= "<i class='fa-solid fa-file-arrow-down text-brand-400 group-hover:scale-110 transition-transform'></i>";
                $html .= "<span class='text-white font-medium truncate'>{$fileName}</span>";
                $html .= "</div>";
                $html .= "<span class='text-[10px] text-dark-muted font-mono whitespace-nowrap ml-2'>{$sizeKb} KB &bull; {$downCount} {$downloadsLabel}</span>";
                $html .= "</a>";
            }
        }

        $html .= "</div></div>";
        return $html;
    }
}
