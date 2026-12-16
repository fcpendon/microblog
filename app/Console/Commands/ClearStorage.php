<?php

namespace App\Console\Commands;

use App\Models\PostImage;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ClearStorage extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:clear-storage {--all}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear storage of stagnant or all uploaded files';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $disk = Storage::disk();

        $files = $disk->allFiles();
        
        if (! $this->option('all')) {
            $files = array_diff($files, $this->getActiveUploadedFiles());
        }

        if (! empty($files)) {
            $disk->delete($files);
        }

        $this->info('Deleted ' . count($files) . ' stagnant file(s)');
    }

    private function getActiveUploadedFiles(): array
    {
        $active_post_images = PostImage::query()
            ->select('image_path')
            ->whereNotNull('image_path');

        $active_user_images = User::query()
            ->select('image_path')
            ->whereNotNull('image_path');

        return $active_post_images
            ->union($active_user_images)
            ->pluck('image_path')
            ->all();
    }
}
