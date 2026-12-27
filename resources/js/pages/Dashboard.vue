<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { FolderKanban, Quote, ListChecks, Inbox, FileWarning } from 'lucide-vue-next';

interface ActivityItem {
    id: number;
    action: string;
    subject: string;
    label: string | null;
    user: string | null;
    when: string | null;
}

const props = defineProps<{
    projectCount: number;
    skillCount: number;
    testimonialCount: number;
    pageViewCount: number;
    contactCount: number;
    unreadCount: number;
    sparkline: number[];
    topPaths: { path: string; views: number }[];
    topReferrers: { host: string; views: number }[];
    ctaClicks: { button: string; label: string; clicks: number; pages: { path: string; clicks: number }[] }[];
    peopleOnlySince: string | null;
    rankedFromStart: boolean;
    contentGapCount: number;
    activity: ActivityItem[];
}>();

const tiles = computed(() => [
    { label: 'Projects', value: props.projectCount, sub: 'total', icon: FolderKanban },
    { label: 'Testimonials', value: props.testimonialCount, sub: 'total', icon: Quote },
    { label: 'Skills', value: props.skillCount, sub: 'total', icon: ListChecks },
    { label: 'Inbox', value: props.contactCount, sub: props.unreadCount ? `${props.unreadCount} unread` : 'all read', icon: Inbox },
    {
        label: 'Content gaps',
        value: props.contentGapCount,
        sub: props.contentGapCount ? 'needs attention' : 'all complete',
        icon: FileWarning,
        href: '/admin/content-gaps',
    },
]);

const chart = computed(() => {
    const data = props.sparkline.length ? props.sparkline : [0];
    const max = Math.max(...data, 1);
    const w = 600;
    const h = 150;
    const step = data.length > 1 ? w / (data.length - 1) : w;
    const pts = data.map((v, i) => [i * step, h - (v / max) * (h - 20) - 8] as const);
    const line = pts.map(([x, y], i) => `${i === 0 ? 'M' : 'L'}${x.toFixed(1)},${y.toFixed(1)}`).join(' ');
    const area = `${line} L${w},${h} L0,${h} Z`;
    const last = pts[pts.length - 1];
    return { line, area, last, w, h };
});

const total30 = computed(() => props.sparkline.reduce((a, b) => a + b, 0));
const fmt = (n: number) => n.toLocaleString('en-US');

// Counting moved to the visitor's browser on this date (CMS-175). Until 30
// days have passed, the two rankings start there instead of 30 days back.
const sinceLabel = computed(() =>
    props.peopleOnlySince
        ? new Date(`${props.peopleOnlySince}T00:00:00`).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
        : null,
);
const rankWindow = computed(() => (props.rankedFromStart && sinceLabel.value ? `since ${sinceLabel.value}` : 'last 30 days'));

const pill = (action: string) => {
    if (action === 'created') return 'bg-accent text-accent-foreground';
    if (action === 'deleted') return 'bg-destructive/10 text-destructive';
    return 'bg-muted text-muted-foreground';
};
</script>

<template>
    <Head title="Dashboard" />
    <AdminLayout title="Dashboard">
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
            <component
                :is="t.href ? Link : Card"
                v-for="t in tiles"
                :key="t.label"
                :href="t.href"
                :class="[
                    'bg-card text-card-foreground border-border block rounded-xl border p-4',
                    t.href ? 'hover:border-primary transition-colors' : '',
                ]"
            >
                <div class="text-muted-foreground flex items-center gap-2 font-mono text-[11px] tracking-wide uppercase">
                    <component :is="t.icon" class="size-4" /> {{ t.label }}
                </div>
                <div class="font-display mt-2 text-3xl font-bold tracking-tight tabular-nums">{{ fmt(t.value) }}</div>
                <div class="text-muted-foreground text-xs">{{ t.sub }}</div>
            </component>
        </div>

        <div class="grid gap-5 lg:grid-cols-[1.6fr_1fr]">
            <Card>
                <CardHeader>
                    <CardTitle>Page views</CardTitle>
                    <span class="bg-accent text-accent-foreground rounded-full px-2.5 py-1 font-mono text-[11px]">last 30 days</span>
                </CardHeader>
                <CardContent>
                    <div class="mb-3 flex items-baseline gap-3">
                        <span class="font-display text-2xl font-bold tabular-nums">{{ fmt(total30) }}</span>
                        <span class="text-muted-foreground font-mono text-xs">in the last 30 days · {{ fmt(pageViewCount) }} all-time</span>
                    </div>
                    <svg :viewBox="`0 0 ${chart.w} ${chart.h}`" preserveAspectRatio="none" class="h-36 w-full">
                        <defs>
                            <linearGradient id="fill" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="var(--primary)" stop-opacity="0.20" />
                                <stop offset="1" stop-color="var(--primary)" stop-opacity="0" />
                            </linearGradient>
                        </defs>
                        <path :d="chart.area" fill="url(#fill)" />
                        <path :d="chart.line" fill="none" stroke="var(--primary)" stroke-width="2.5" />
                        <circle :cx="chart.last[0]" :cy="chart.last[1]" r="4" fill="var(--primary)" />
                    </svg>
                    <p v-if="sinceLabel" class="text-muted-foreground mt-3 text-xs">
                        Since {{ sinceLabel }} these figures count people only: a view is reported by the visitor's browser. Earlier figures
                        include automated traffic.
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Top pages</CardTitle>
                    <span class="text-muted-foreground font-mono text-[11px]">{{ rankWindow }}</span>
                </CardHeader>
                <CardContent class="p-0">
                    <div v-if="topPaths.length" class="flex flex-col">
                        <div
                            v-for="(p, i) in topPaths"
                            :key="p.path"
                            class="flex items-center justify-between px-5 py-2.5 text-sm"
                            :class="i % 2 ? 'bg-muted/40' : ''"
                        >
                            <span class="text-muted-foreground truncate font-mono">{{ p.path }}</span>
                            <span class="font-mono font-semibold tabular-nums">{{ fmt(p.views) }}</span>
                        </div>
                    </div>
                    <p v-else class="text-muted-foreground px-5 py-6 text-sm">No page views recorded yet.</p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Top referrers</CardTitle>
                    <span class="text-muted-foreground font-mono text-[11px]">{{ rankWindow }}</span>
                </CardHeader>
                <CardContent class="p-0">
                    <div v-if="topReferrers.length" class="flex flex-col">
                        <div
                            v-for="(r, i) in topReferrers"
                            :key="r.host"
                            class="flex items-center justify-between px-5 py-2.5 text-sm"
                            :class="i % 2 ? 'bg-muted/40' : ''"
                        >
                            <span class="text-muted-foreground truncate font-mono">{{ r.host }}</span>
                            <span class="font-mono font-semibold tabular-nums">{{ fmt(r.views) }}</span>
                        </div>
                    </div>
                    <p v-else class="text-muted-foreground px-5 py-6 text-sm">No referrers recorded yet.</p>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>Contact button clicks</CardTitle>
                <span class="text-muted-foreground font-mono text-[11px]">last 30 days</span>
            </CardHeader>
            <CardContent class="p-0">
                <div class="flex flex-col">
                    <div
                        v-for="(c, i) in ctaClicks"
                        :key="c.button"
                        class="flex items-baseline justify-between gap-4 px-5 py-2.5 text-sm"
                        :class="i % 2 ? 'bg-muted/40' : ''"
                    >
                        <span class="shrink-0 font-medium">{{ c.label }}</span>
                        <span class="text-muted-foreground min-w-0 flex-1 truncate text-right font-mono text-xs">
                            <template v-for="(p, j) in c.pages" :key="p.path"
                                >{{ j ? ' · ' : '' }}{{ p.path }} {{ fmt(p.clicks) }}</template
                            >
                        </span>
                        <span class="w-10 shrink-0 text-right font-mono font-semibold tabular-nums">{{ fmt(c.clicks) }}</span>
                    </div>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Recent activity</CardTitle>
            </CardHeader>
            <CardContent class="p-0">
                <div v-if="activity.length" class="flex flex-col">
                    <div
                        v-for="a in activity"
                        :key="a.id"
                        class="border-border flex flex-wrap items-center gap-3 border-b px-5 py-3 text-sm last:border-b-0"
                    >
                        <span class="rounded-full px-2.5 py-0.5 font-mono text-[11px]" :class="pill(a.action)">{{ a.action }}</span>
                        <span
                            >{{ a.subject }} <b v-if="a.label" class="font-semibold">{{ a.label }}</b></span
                        >
                        <span class="text-muted-foreground ml-auto font-mono text-[11px]">{{ a.user }} · {{ a.when }}</span>
                    </div>
                </div>
                <p v-else class="text-muted-foreground px-5 py-6 text-sm">No activity yet.</p>
            </CardContent>
        </Card>
    </AdminLayout>
</template>
