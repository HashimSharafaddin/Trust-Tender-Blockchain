@props([
    'deadline' => null,
    'compact' => false, // For tables/compact spaces
    'showLabel' => true,
    'label' => null,
])

@if($deadline)
@php
    // Get server time in milliseconds
    $serverTime = now()->timestamp * 1000;
    
    // Get deadline timestamp in milliseconds
    if ($deadline instanceof \Carbon\Carbon) {
        $deadlineTimestamp = $deadline->copy()->setTimezone(config('app.timezone'))->timestamp * 1000;
    } elseif (is_string($deadline)) {
        $deadlineTimestamp = \Carbon\Carbon::parse($deadline)->setTimezone(config('app.timezone'))->timestamp * 1000;
    } else {
        $deadlineTimestamp = $deadline;
    }
    $isRTL = app()->getLocale() === 'ar';
@endphp

<div 
    x-data="countdownTimer({{ $deadlineTimestamp }}, {{ $serverTime }})"
    class="countdown-timer {{ $compact ? 'compact' : '' }}"
    :class="{ 'expired': isExpired }"
>
    @if($showLabel)
    <div class="text-xs font-semibold {{ $compact ? 'mb-1' : 'mb-2' }} text-gray-700 dark:text-gray-300">
        {{ $label ?? translate('time_remaining') }}
    </div>
    @endif
    
    <div
        class="inline-flex {{ $compact ? 'w-auto' : 'w-full sm:w-auto' }} items-center gap-2 {{ $compact ? 'flex-wrap' : 'flex-wrap sm:flex-nowrap' }}"
        :class="{'flex-row-reverse': {{ $isRTL ? 'true' : 'false' }}}"
    >
        <template x-if="!isExpired">
            <div
                class="inline-flex items-center gap-2 flex-wrap rounded-2xl border shadow-sm ring-1 ring-inset transition-colors"
                :class="[containerClass, '{{ $compact ? 'px-2 py-1' : 'px-3 py-2 sm:px-4' }}']"
            >
                <template x-if="days > 0">
                    <div class="flex items-center gap-1 {{ $compact ? 'text-xs' : 'text-sm' }} font-semibold tabular-nums">
                        <span x-text="days"></span>
                        <span class="opacity-80">{{ translate('days') }}</span>
                    </div>
                </template>
                <template x-if="hours > 0 || days > 0">
                    <div class="flex items-center gap-1 {{ $compact ? 'text-xs' : 'text-sm' }} font-semibold tabular-nums">
                        <span x-text="hours"></span>
                        <span class="opacity-80">{{ translate('hours') }}</span>
                    </div>
                </template>
                <div class="flex items-center gap-1 {{ $compact ? 'text-xs' : 'text-sm' }} font-semibold tabular-nums">
                    <span x-text="minutes"></span>
                    <span class="opacity-80">{{ translate('minutes') }}</span>
                </div>
                <div class="flex items-center gap-1 {{ $compact ? 'text-xs' : 'text-sm' }} font-semibold tabular-nums">
                    <span x-text="seconds"></span>
                    <span class="opacity-80">{{ translate('seconds') }}</span>
                </div>
            </div>
        </template>
        <template x-if="isExpired">
            <div
                class="inline-flex items-center gap-1 rounded-2xl border px-3 py-2 {{ $compact ? 'text-xs' : 'text-sm' }} font-semibold shadow-sm ring-1 ring-inset transition-colors"
                :class="expiredClass"
            >
                <span class="tabular-nums">{{ translate('expired') }}</span>
            </div>
        </template>
    </div>
</div>

@once
<script>
if (typeof window.countdownTimerRegistered === 'undefined') {
    window.countdownTimerRegistered = true;
    document.addEventListener('alpine:init', () => {
        Alpine.data('countdownTimer', (deadlineTimestamp, serverTimeOnLoad) => {
            // Calculate offset between server time and client time on page load
            const clientTimeOnLoad = Date.now();
            const timeOffset = serverTimeOnLoad - clientTimeOnLoad;
            
            return {
                days: 0,
                hours: 0,
                minutes: 0,
                seconds: 0,
                isExpired: false,
                tone: 'ok', // ok | warn | danger
                interval: null,
                deadlineTimestamp: deadlineTimestamp,
                timeOffset: timeOffset,

                get containerClass() {
                    if (this.tone === 'danger') {
                        return 'bg-red-50 text-red-900 border-red-200 ring-red-200/70 dark:bg-red-950/40 dark:text-red-100 dark:border-red-900/60 dark:ring-red-900/50';
                    }
                    if (this.tone === 'warn') {
                        return 'bg-amber-50 text-amber-900 border-amber-200 ring-amber-200/70 dark:bg-amber-950/40 dark:text-amber-100 dark:border-amber-900/60 dark:ring-amber-900/50';
                    }
                    return 'bg-emerald-50 text-emerald-900 border-emerald-200 ring-emerald-200/70 dark:bg-emerald-950/35 dark:text-emerald-100 dark:border-emerald-900/60 dark:ring-emerald-900/50';
                },

                get expiredClass() {
                    return 'bg-red-50 text-red-700 border-red-200 ring-red-200/70 dark:bg-red-950/40 dark:text-red-200 dark:border-red-900/60 dark:ring-red-900/50';
                },

                init() {
                    this.updateCountdown();
                    this.interval = setInterval(() => {
                        this.updateCountdown();
                    }, 1000);
                },

                updateCountdown() {
                    // Get current client time and adjust with offset to get server time
                    const clientNow = Date.now();
                    const serverNow = clientNow + this.timeOffset;
                    const diff = this.deadlineTimestamp - serverNow;

                    if (diff <= 0) {
                        this.days = 0;
                        this.hours = 0;
                        this.minutes = 0;
                        this.seconds = 0;
                        this.isExpired = true;
                        this.tone = 'danger';
                        if (this.interval) {
                            clearInterval(this.interval);
                            this.interval = null;
                        }
                        return;
                    }

                    this.isExpired = false;

                    // Tone thresholds (material-ish urgency): <= 1h danger, <= 24h warn, else ok
                    if (diff <= 1000 * 60 * 60) {
                        this.tone = 'danger';
                    } else if (diff <= 1000 * 60 * 60 * 24) {
                        this.tone = 'warn';
                    } else {
                        this.tone = 'ok';
                    }
                    this.days = Math.floor(diff / (1000 * 60 * 60 * 24));
                    this.hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    this.minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                    this.seconds = Math.floor((diff % (1000 * 60)) / 1000);
                },

                destroy() {
                    if (this.interval) {
                        clearInterval(this.interval);
                        this.interval = null;
                    }
                }
            };
        });
    });
}
</script>
@endonce

<style>
/* Keep minimal CSS; layout is handled by Tailwind utility classes. */
.countdown-timer.compact { font-size: 0.75rem; }
</style>
@endif

