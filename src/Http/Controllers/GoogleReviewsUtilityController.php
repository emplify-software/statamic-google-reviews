<?php

namespace EmplifySoftware\StatamicGoogleReviews\Http\Controllers;
use EmplifySoftware\StatamicGoogleReviews\Helpers\GoogleReviewsHelper;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use Statamic\Facades\YAML;
use Statamic\Http\Controllers\CP\CpController;

class GoogleReviewsUtilityController extends CpController
{
    /**
     * Display the Google Reviews utility.
     */
    public function utility()
    {
        $status = $this->getStatus();
        $lastUpdate = $status['lastUpdate'] ?? -1;
        $places = $status['places'] ?? [];
        $error = $status['error'] ?? null;
        $locale = GoogleReviewsHelper::getLocale();

        return Inertia::render('google-reviews::Utility', [
            'lastUpdate' => $lastUpdate,
            'places' => $places,
            'error' => $error,
            'locale' => $locale,
        ]);

    }

    /**
     * Crawls the latest Google Reviews.
     */
    public function update(): RedirectResponse
    {
        try {
            Artisan::call('emplify-software:google-reviews:crawl');
        }
        catch (Exception $e) {}
        finally {
            return response()->redirectTo(cp_route('utilities.google-reviews'));
        }
    }

    /*
     * Get the crawler status from the status file.
     * @return array|null The status data or null if the file does not exist.
     */
    protected function getStatus(): ?array
    {
        $statusFile = storage_path('google-reviews/status.yaml');
        if (! file_exists($statusFile)) {
            return null;
        }

        return YAML::parse(file_get_contents($statusFile));
    }

}
