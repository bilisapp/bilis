{{-- One post as a feed reader gets it: the answer, the prose and the questions,
     in plain markup because no stylesheet comes along. --}}
@if ($post->answer)
<p>{{ $post->answer }}</p>
@endif
{!! $rendered->html !!}
@if ($post->faq !== [])
<h2>{{ __('public/chrome.faq_heading') }}</h2>
<dl>
@foreach ($post->faq as $entry)
<dt>{{ $entry['q'] }}</dt>
<dd>{{ $entry['a'] }}</dd>
@endforeach
</dl>
@endif
