<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Exception;
use Aws\S3\S3Client;

class S3Service
{
    protected $disk;

    public function __construct()
    {
        // Create a new S3 client with v4 signature
        $s3Client = new S3Client([
            'version' => 'latest',
            'region'  => config('filesystems.disks.s3.region'),
            'credentials' => [
                'key'    => config('filesystems.disks.s3.key'),
                'secret' => config('filesystems.disks.s3.secret'),
            ],
            'signature_version' => 'v4',
            'use_path_style_endpoint' => true
        ]);

        // Override the default S3 client
        Storage::extend('s3', function($app, $config) use ($s3Client) {
            $config['client'] = $s3Client;
            return Storage::createS3Driver($config);
        });

        $this->disk = Storage::disk('s3');
    }

    /**
     * Upload a file to either S3 or local storage
     * 
     * @param object $file The file to upload (UploadedFile instance)
     * @param string $directory The subdirectory for the upload (e.g., 'blogs', 'menu-categories')
     * @return string Returns the file URL
     */
    public function uploadFile(object $file, string $directory = 'uploads')
    {
        // Clean and format the filename
        $extension = $file->getClientOriginalExtension();
        $filename = substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 30) 
            . '-' . time() . '.' . $extension;
        $filename = preg_replace("/[^a-z0-9\_\-\.]/i", '', $filename);
        
        // Build the file path
        $filepath = trim($directory, '/') . '/' . $filename;
        
        try {
            \Log::info('Attempting S3 upload', [
                'path' => $filepath,
                'mime' => $file->getMimeType()
            ]);
            
            $uploaded = $this->disk->put($filepath, file_get_contents($file->getRealPath()));
            
            if (!$uploaded) {
                throw new Exception('Failed to upload file to S3');
            }
            
            $fileUrl = $this->disk->url($filepath);
            
            \Log::info('S3 upload successful', [
                'path' => $filepath,
                'url' => $fileUrl
            ]);
            
            return $fileUrl;
            
        } catch (Exception $e) {
            \Log::error('File upload failed', [
                'error' => $e->getMessage(),
                'storage' => config('filesystems.default'),
                'file' => [
                    'name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'mime' => $file->getMimeType()
                ]
            ]);
            throw new Exception('Failed to upload file: ' . $e->getMessage());
        }
    }
}