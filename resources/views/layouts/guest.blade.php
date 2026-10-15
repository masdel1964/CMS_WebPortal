{{-- Compone il layout pubblico con il logo dell’organizzazione. --}}
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $organizationName = \App\Models\AppSetting::organizationName();
        $organizationLogoPath = \App\Models\AppSetting::organizationLogoPath();
        $hasOrganizationLogo = $organizationLogoPath
            && \Illuminate\Support\Facades\Storage::disk("public")->exists($organizationLogoPath);
        $organizationLogoUrl = $hasOrganizationLogo
            ? asset("storage/".ltrim($organizationLogoPath, "/"))
            : asset("images/logo_default.png");
    @endphp
    <title>@yield('title', $organizationName)</title>
    <link rel="stylesheet" href="{{ asset('css/guest.css') }}?v={{ filemtime(public_path('css/guest.css')) }}">
    @stack("styles")
</head>
<body class="@yield('body-class')">
    <header class="header">
        <div class="logo">
            <img src="{{ $organizationLogoUrl }}" alt="{{ $organizationName }}">
        </div>
        @yield("header-content")
    </header>

    <div class="guest-content">
        @yield('content')
    </div>
</body>
</html>
