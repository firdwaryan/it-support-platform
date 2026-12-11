@extends('layouts/default')

@section('title')
    Editor &amp; Cetak Surat BAST
    @parent
@stop

@section('header_right')
    <a href="{{ route('tools.bast.index') }}" class="btn btn-default btn-sm">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Riwayat BAST
    </a>
@stop

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="box box-default">
                <div class="box-body" style="padding: 0; overflow: hidden; border-radius: 4px;">
                    <iframe
                        id="bastEditorFrame"
                        src="{{ $iframeUrl }}"
                        title="Editor & Cetak Surat BAST"
                        style="width: 100%; min-height: 980px; border: 0; display: block; background: #f4f6f9;"
                    ></iframe>
                </div>
            </div>
        </div>
    </div>
@stop

@section('moar_scripts')
    <script>
        (function () {
            var frame = document.getElementById('bastEditorFrame');
            if (!frame) return;
            var resize = function () {
                try {
                    var doc = frame.contentDocument || frame.contentWindow.document;
                    if (doc && doc.body) {
                        var h = Math.max(doc.body.scrollHeight, doc.documentElement.scrollHeight, 980);
                        frame.style.height = (h + 24) + 'px';
                    }
                } catch (e) {}
            };
            frame.addEventListener('load', function () {
                resize();
                setTimeout(resize, 400);
            });
        })();
    </script>
@stop
