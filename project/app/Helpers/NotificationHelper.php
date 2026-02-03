<?php

namespace App\Helpers;

class NotificationHelper
{
    /**
     * Get the SVG icon for a notification type
     */
    public static function getIcon($type)
    {
        $icons = [
            'new_client' => self::userPlusIcon(),
            'new_contractor' => self::userPlusIcon(),
            'account_approved' => self::checkCircleIcon(),
            'account_suspended' => self::xCircleIcon(),
            'new_project' => self::folderPlusIcon(),
            'new_bid' => self::documentPlusIcon(),
            'project_deadline' => self::clockIcon(),
            'bid_rejected' => self::xCircleIcon(),
            'project_opened' => self::folderOpenIcon(),
            'bid_won' => self::trophyIcon(),
            'bid_loose' => self::alertCircleIcon(),
            'evaluation_started' => self::clockIcon(),
        ];

        return $icons[$type] ?? self::bellIcon();
    }

    /**
     * Get notification title translation key
     */
    public static function getTitleKey($type)
    {
        return "notification_{$type}_title";
    }

    /**
     * Get notification description translation key
     */
    public static function getDescriptionKey($type)
    {
        return "notification_{$type}_description";
    }

    /**
     * Format notification description with variables
     */
    public static function formatDescription($type, $data)
    {
        $descriptionKey = self::getDescriptionKey($type);
        $description = translate($descriptionKey);

        // Replace variables in description
        $replacements = [
            '{company_name}' => $data['company_name'] ?? $data['client_company_name'] ?? $data['contractor_company_name'] ?? '',
            '{project_title}' => $data['project_title'] ?? $data['title'] ?? '',
            '{person_name}' => $data['person_name'] ?? '',
        ];

        foreach ($replacements as $key => $value) {
            $description = str_replace($key, $value, $description);
        }

        return $description;
    }

    /**
     * Get the route URL for a notification based on its type
     */
    public static function getRouteUrl($type, $data, $notification)
    {
        $targetUrl = '#';

        switch ($type) {
            case 'new_client':
                // Try data first, then notification's client_id column
                $clientId = $data['client_id'] ?? ($notification ? $notification->client_id : null);
                if ($clientId) {
                    $targetUrl = route('admin.clients.show', $clientId);
                }
                break;
            
            case 'new_contractor':
                // Try data first, then notification's contractor_id column
                $contractorId = $data['contractor_id'] ?? ($notification ? $notification->contractor_id : null);
                if ($contractorId) {
                    $targetUrl = route('admin.contractors.show', $contractorId);
                }
                break;
            
            case 'new_project':
            case 'new_bid':
            case 'project_deadline':
            case 'project_opened':
            case 'bid_won':
            case 'bid_loose':
            case 'bid_rejected':
            case 'evaluation_started':
                // Get project_id from data
                $projectId = $data['project_id'] ?? null;
                if ($projectId) {
                    // Determine which route based on user type
                    if (\Illuminate\Support\Facades\Auth::guard('admin')->check()) {
                        $targetUrl = route('admin.projects.show', $projectId);
                    } elseif (\Illuminate\Support\Facades\Auth::guard('client')->check()) {
                        $targetUrl = route('client.projects.show', $projectId);
                    } elseif (\Illuminate\Support\Facades\Auth::guard('contractor')->check()) {
                        $targetUrl = route('contractor.projects.show', $projectId);
                    }
                }
                break;
            
            default:
                $targetUrl = '#';
        }

        // Wrap target with "mark as read then redirect" route so clicking marks status=1
        if ($targetUrl !== '#' && $notification && isset($notification->id)) {
            if (\Illuminate\Support\Facades\Auth::guard('admin')->check()) {
                return route('admin.notifications.go', ['notification' => $notification->id, 'redirect' => $targetUrl]);
            } elseif (\Illuminate\Support\Facades\Auth::guard('client')->check()) {
                return route('client.notifications.go', ['notification' => $notification->id, 'redirect' => $targetUrl]);
            } elseif (\Illuminate\Support\Facades\Auth::guard('contractor')->check()) {
                return route('contractor.notifications.go', ['notification' => $notification->id, 'redirect' => $targetUrl]);
            }
        }

        return $targetUrl;
    }

    // Icon SVG definitions
    private static function userPlusIcon()
    {
        return '<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>';
    }

    private static function checkCircleIcon()
    {
        return '<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
    }

    private static function xCircleIcon()
    {
        return '<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
    }

    private static function folderPlusIcon()
    {
        return '<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>';
    }

    private static function documentPlusIcon()
    {
        return '<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>';
    }

    private static function clockIcon()
    {
        return '<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
    }

    private static function folderOpenIcon()
    {
        return '<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 19a2 2 0 01-2-2V7a2 2 0 012-2h4l2 2h12a2 2 0 012 2v1M5 19h14a2 2 0 002-2v-5a2 2 0 00-2-2H9a2 2 0 00-2 2v5a2 2 0 01-2 2z"></path></svg>';
    }

    private static function trophyIcon()
    {
        return '<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path></svg>';
    }

    private static function alertCircleIcon()
    {
        return '<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
    }

    private static function bellIcon()
    {
        return '<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>';
    }
}

