@php use App\Support\Operator; @endphp
<p>
    {{ Operator::get('name') }}<br>
    @foreach (Operator::addressLines() as $line){{ $line }}<br>@endforeach
    <a href="mailto:{{ Operator::get('email') }}">{{ Operator::get('email') }}</a>
    @if (Operator::get('phone'))<br>{{ Operator::get('phone') }}@endif
</p>
