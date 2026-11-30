<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Espace DIVA' }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body x-data="{ sidebarOpen: false }">

    <div class="sidebar-overlay" :class="{ active: sidebarOpen }" @click="sidebarOpen = false"></div>

    <x-layout.sidebar />

    <div class="main-wrapper">
        <x-layout.navbar />

        <main class="main-content">
            @if(session('success'))
                <x-ui.alert type="success">{{ session('success') }}</x-ui.alert>
            @endif
            @if(session('warning'))
                <x-ui.alert type="warning">{{ session('warning') }}</x-ui.alert>
            @endif
            @if(session('error'))
                <x-ui.alert type="danger">{{ session('error') }}</x-ui.alert>
            @endif
            @if($errors->any())
                <x-ui.alert type="danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif

            {{ $slot }}
        </main>
    </div>

    {{-- Confirmation globale (enregistrer, créer, mettre à jour…) --}}
    <x-ui.confirm-dialog />

</body>
</html>
