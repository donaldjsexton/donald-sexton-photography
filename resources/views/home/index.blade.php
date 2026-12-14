@extends('layouts.app')

@section('title', 'Clearwater Wedding Photographer, Calm & Natural | Donald Sexton')
@section('meta_description', 'Calm, natural wedding photography in Clearwater and across Tampa Bay. See full wedding stories, clear collection pricing, and check your date.')
@section('canonical_url', url()->current())
@section('og_image', $content->leadImage() ?: '')
@section('og_image_alt', 'Donald Sexton Photography')
@section('body_class', 'home-page')

@section('content')
    @if ($homeBlocks->isNotEmpty())
        <x-blocks :blocks="$homeBlocks" />
    @else
        <x-home.hero :content="$content" />
        <x-home.statement :content="$content" />
        <x-home.discover :content="$content" />
        <x-home.portfolio :content="$content" />
        <x-home.journal :content="$content" />
        <x-home.reviews />
        <x-home.inquiry />
    @endif

    <x-home.faq :content="$content" />
@endsection
