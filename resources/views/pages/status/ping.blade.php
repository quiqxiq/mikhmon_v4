<div id="pingX" class="col-12">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">{{ $title }}</h3>
        </div>
        <div class="card-body">
            @if ($host !== '')
                Host : {{ $host }}&nbsp; Port : {{ $port }}<br>
            @endif
            <b class="{{ $tone }}">{{ $headline }}</b>@if ($ok_ms !== null) (TCP terhubung dalam {{ $ok_ms }} ms)@endif
            @if ($detail !== '')
                <br>Penyebab : {{ $detail }}
            @endif
            @foreach ($lines as $line)
                <br>{{ $line }}
            @endforeach
            <br><span class="pointer btn bg-grey" onclick="closeX()"><i class="fa fa-close text-red "></i> Close</span>
        </div>
    </div>
</div>
