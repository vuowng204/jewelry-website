@extends('layouts.layoutmaster')

@section('title', $current['title'].' | Tin tức | Luna Jewelry')

@section('content')
    <div class="border-b border-[#efebe4] bg-[#f8f6f2] px-5 py-10 text-center sm:py-12">
        <p class="text-xs font-medium uppercase tracking-[0.2em] text-[#9e783a]">Tin tức</p>
        <h1 class="mt-2 font-storefront-heading text-3xl font-medium text-[#1c1714] sm:text-4xl">{{ $current['title'] }}</h1>
        <p class="mx-auto mt-3 max-w-2xl text-sm text-[#6e675e]">{{ $current['summary'] }}</p>
    </div>

    <div class="bg-white">
        <div class="mx-auto max-w-5xl px-5 py-10 lg:px-8">
            <div class="mb-8 flex flex-wrap gap-2 border-b border-[#efebe4] pb-4">
                @foreach ($topics as $slug => $topic)
                    <a
                        href="{{ route('pages.news', $slug) }}"
                        class="rounded-md px-4 py-2 text-xs font-medium uppercase tracking-[0.12em] transition {{ $activeTopic === $slug ? 'bg-[#23201d] text-[#faf9f7]' : 'bg-[#f8f6f2] text-[#66625d] hover:text-[#1f1d1a]' }}"
                    >
                        {{ $topic['title'] }}
                    </a>
                @endforeach
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                @foreach ($current['items'] as $item)
                    <article class="rounded-xl border border-[#e8e3db] bg-white p-6 transition hover:border-[#b89762]">
                        <p class="text-xs font-medium uppercase tracking-[0.12em] text-[#9e783a]">{{ $item['date'] }}</p>
                        <h2 class="mt-2 font-storefront-heading text-xl text-[#1f1d1a]">{{ $item['title'] }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-[#6e675e]">{{ $item['desc'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
@endsection
