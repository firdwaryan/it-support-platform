@extends('layouts/default')

@section('title')
    Generator QR &amp; Kode Aset
    @parent
@stop

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="box box-default">
                <div class="box-body" style="padding: 0; overflow: hidden; border-radius: 4px;">
                    <iframe
                        id="generatorFrame"
                        src="{{ $iframeUrl }}"
                        title="Generator QR & Kode Aset"
                        style="width: 100%; min-height: 760px; border: 0; display: block; background: #ffffff;"
                    ></iframe>
                </div>
            </div>
        </div>
    </div>
@stop

@section('moar_scripts')
    <script>
        (function () {
            var frame = document.getElementById('generatorFrame');
            if (!frame) return;
            var resize = function () {
                try {
                    var doc = frame.contentDocument || frame.contentWindow.document;
                    if (doc && doc.body) {
                        var h = Math.max(doc.body.scrollHeight, doc.documentElement.scrollHeight, 760);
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
