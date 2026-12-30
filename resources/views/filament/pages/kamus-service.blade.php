<x-filament-panels::page>
    @include('repair.kamus', ['kamusUi' => 'filament'])
    <script>
        window.addEventListener('load', () => {
            setTimeout(() => {
                const page = document.querySelector('.kamus-page');
                if (window.Alpine || (page && page._x_dataStack)) return;
                const script = document.createElement('script');
                script.src = @json(asset('js/vendor/alpine.min.js'));
                script.defer = true;
                document.head.appendChild(script);
            }, 400);
        });
    </script>
</x-filament-panels::page>

