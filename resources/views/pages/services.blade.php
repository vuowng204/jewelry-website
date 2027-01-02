@extends('layouts.layoutmaster')

@section('title', $current['title'].' | Dịch vụ | Luna Jewelry')

@section('content')
    <div class="border-b border-[#efebe4] bg-[#f8f6f2] px-5 py-10 text-center sm:py-12">
        <p class="text-xs font-medium uppercase tracking-[0.2em] text-[#9e783a]">Dịch vụ & Chính sách</p>
        <h1 class="mt-2 font-storefront-heading text-3xl font-medium text-[#1c1714] sm:text-4xl">{{ $current['title'] }}</h1>
        <p class="mx-auto mt-3 max-w-2xl text-sm text-[#6e675e]">{{ $current['summary'] }}</p>
    </div>

    <div class="bg-white">
        <div class="mx-auto max-w-5xl px-5 py-10 lg:px-8">
            <div class="mb-8 flex flex-wrap gap-2 border-b border-[#efebe4] pb-4">
                @foreach ($policies as $slug => $policy)
                    <a
                        href="{{ route('pages.services', $slug) }}"
                        class="rounded-md px-4 py-2 text-xs font-medium uppercase tracking-[0.12em] transition {{ $activePolicy === $slug ? 'bg-[#23201d] text-[#faf9f7]' : 'bg-[#f8f6f2] text-[#66625d] hover:text-[#1f1d1a]' }}"
                    >
                        {{ $policy['title'] }}
                    </a>
                @endforeach
            </div>

            <section class="rounded-xl border border-[#e8e3db] bg-[#faf8f4] p-6 sm:p-8">
                <h2 class="font-storefront-heading text-2xl text-[#1f1d1a]">{{ $current['title'] }}</h2>
                <ul class="mt-4 space-y-3 text-sm leading-relaxed text-[#4a453e]">
                    @foreach ($current['points'] as $point)
                        <li class="flex items-start gap-2.5">
                            <span class="mt-1 text-[#b89762]" aria-hidden="true">•</span>
                            <span>{{ $point }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
@endsection
