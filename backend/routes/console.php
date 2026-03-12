<?php
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Services\ElasticsearchService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:create-search-indices', function () {
    $service = app(ElasticsearchService::class);
    $service->createIndices();
    $this->info('Elasticsearch indices created!');
})->purpose('Create Elasticsearch indices');
