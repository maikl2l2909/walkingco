<?php

use Illuminate\Database\Seeder;


class UpdateRedirects extends Seeder
{
    public function run()
    {
        try {
            $redirectIds = \App\Models\ResolvedRedirect::select('id')
                ->where('to', 'like', '%+%')
                ->get()
                ->pluck('id')
                ->toArray();
            $redirectGroups = array_chunk($redirectIds, 500);

            foreach ($redirectGroups as $group) {
                $redirects = \App\Models\ResolvedRedirect::select('id', 'to')
                    ->whereIn('id', $group)
                    ->get();

                foreach ($redirects as $redirect) {
                    $redirect->to = str_replace('+', '%20', $redirect->to);
                    $redirect->save();
                }
            }
        } catch (Exception $exception) {
            \Illuminate\Support\Facades\Log::error('Update redirects failed');
        }
    }
}
