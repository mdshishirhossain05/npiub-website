@props(['value' => null])
{{--
    Writing that may or may not have been formatted.

    Everything typed before these fields had an editor is plain text with line
    breaks in it, and everything typed since is HTML. Both have to render, so
    the two cases are decided here once instead of being repeated at every
    place that shows a biography, a job description or a paragraph of welcome.

    Plain text is escaped and its line breaks kept; formatted text is printed as
    written, which is what an editor the university controls is for.
--}}
@php $value = (string) ($value ?? ''); @endphp
@if (str_contains($value, '<'))
{!! $value !!}
@else
<p>{!! nl2br(e($value)) !!}</p>
@endif
