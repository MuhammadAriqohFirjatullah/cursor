<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h3 class="text-lg font-semibold mb-4">Forest Conservation Document Security System</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div class="bg-blue-50 dark:bg-blue-900 p-4 rounded-lg">
                            <h4 class="font-semibold text-blue-800 dark:text-blue-200">Documents</h4>
                            <p class="text-blue-600 dark:text-blue-300">Manage your forest conservation documents</p>
                        </div>
                        
                        <div class="bg-green-50 dark:bg-green-900 p-4 rounded-lg">
                            <h4 class="font-semibold text-green-800 dark:text-green-200">Security</h4>
                            <p class="text-green-600 dark:text-green-300">AES-256-GCM encryption & ClamAV scanning</p>
                        </div>
                        
                        <div class="bg-purple-50 dark:bg-purple-900 p-4 rounded-lg">
                            <h4 class="font-semibold text-purple-800 dark:text-purple-200">Audit</h4>
                            <p class="text-purple-600 dark:text-purple-300">Complete audit trail for all activities</p>
                        </div>
                    </div>

                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="font-semibold mb-2">Welcome, {{ Auth::user()->name }}!</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Role: {{ Auth::user()->getRoleNames()->first() ?? 'No role assigned' }}
                        </p>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Last login: {{ Auth::user()->last_login_at ? Auth::user()->last_login_at->format('Y-m-d H:i:s') : 'Never' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
