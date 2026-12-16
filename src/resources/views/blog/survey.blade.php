@extends('layouts.blog')

@section('title', $poll->title . ' — ' . $siteTitle)

@section('content')
    @include('blog.partials.poll-widget', [
        'poll' => $poll,
        'currentLang' => $currentLang ?? 'ja',
        'alreadyVoted' => $alreadyVoted ?? false,
        'agg' => $agg,
    ])
@endsection
