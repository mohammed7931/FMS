@foreach(['design.css','interface.css'] as $file)
    <link rel="stylesheet" href="{{ asset('fms/'.$file).'?v='.filemtime(public_path('fms/'.$file)) }}">
@endforeach
<script src="{{ asset('fms/interface.js').'?v='.filemtime(public_path('fms/interface.js')) }}"></script>
