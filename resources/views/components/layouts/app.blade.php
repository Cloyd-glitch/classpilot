<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title.' — '.config('app.name') : config('app.name') }}</title>

    <script>
        (function () {
            const stored = localStorage.getItem('classpilot-theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (stored === 'dark' || (!stored && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full flex flex-col bg-[var(--cp-bg)] text-[var(--cp-text)]">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-4 focus:py-2 focus:rounded-[var(--cp-radius-sm)] focus:bg-[var(--cp-primary)] focus:text-white">
        Skip to content
    </a>

    @php
        $currentSchool = app(\App\Services\TenantContext::class)->school();
        $authUser = auth()->user();
    @endphp

    <header class="border-b border-[var(--cp-border)] bg-[var(--cp-surface)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 min-h-16 py-2 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
                <a href="{{ $authUser ? ($authUser->isSuperAdmin() ? route('admin.schools.index') : route('dashboard')) : route('home') }}" class="flex items-center gap-2 font-semibold text-lg tracking-tight text-[var(--cp-text)] shrink-0">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white text-sm font-bold" aria-hidden="true">CP</span>
                    <span>{{ config('app.name') }}</span>
                </a>

                @if ($currentSchool)
                    <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-[var(--cp-text-muted)] truncate max-w-48">
                        {{ $currentSchool->name }}
                    </span>
                @elseif ($authUser?->isSuperAdmin())
                    <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]">
                        Platform Admin
                    </span>
                @endif

                @auth
                    <nav aria-label="Primary navigation" class="hidden md:flex items-center gap-1 ml-2">
                        <x-nav-links :user="$authUser" :school="$currentSchool" />
                    </nav>
                @endauth
            </div>

            <div class="flex items-center gap-2">
                @auth
                    <span class="hidden sm:inline text-sm text-[var(--cp-text-muted)]">
                        {{ $authUser->name }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] text-[var(--cp-text)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                            Sign out
                        </button>
                    </form>
                @else
                    @if (! request()->routeIs('login'))
                        <a href="{{ route('login') }}" class="px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] text-[var(--cp-text)] hover:bg-[var(--cp-surface-muted)]">
                            Sign in
                        </a>
                    @endif
                    @if (! $currentSchool && ! request()->routeIs('register-school.*'))
                        <a href="{{ route('register-school.create') }}" class="px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)]">
                            Register school
                        </a>
                    @endif
                @endauth

                <button
                    type="button"
                    onclick="window.classPilotTheme.toggle()"
                    class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] text-[var(--cp-text)] hover:bg-[var(--cp-surface-muted)] cursor-pointer"
                    aria-label="Toggle color theme"
                >
                    <span class="dark:hidden">Dark</span>
                    <span class="hidden dark:inline">Light</span>
                </button>
            </div>
        </div>

        @auth
            <nav aria-label="Mobile navigation" class="md:hidden border-t border-[var(--cp-border)] px-4 py-2 flex items-center gap-2 overflow-x-auto">
                <x-nav-links :user="$authUser" :school="$currentSchool" :mobile="true" />
            </nav>
        @endauth
    </header>

    <main id="main-content" class="flex-1">
        @if ($currentSchool && $authUser?->isSchoolAdmin() && ! $currentSchool->hasActiveSubscription() && filled(config('billing.price_id')))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-4">
                <div role="status" class="rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface-muted)] px-4 py-3 text-sm text-[var(--cp-text)]">
                    This school does not have an active subscription.
                    <a href="{{ route('billing.edit') }}" class="font-medium text-[var(--cp-primary)] hover:underline">Review billing</a>.
                </div>
            </div>
        @endif

        @if (session('status'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-4">
                <div role="status" class="rounded-[var(--cp-radius-sm)] border border-[var(--cp-success)] bg-[var(--cp-success-soft)] px-4 py-3 text-sm font-medium text-[var(--cp-text)]">
                    {{ session('status') }}
                </div>
            </div>
        @endif

        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
