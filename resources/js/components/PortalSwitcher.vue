<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { LayoutGrid, Search } from 'lucide-vue-next';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { computed, ref, watch } from 'vue';
import AppIcon from '@/components/AppIcon.vue';
import { portalSections } from '@/lib/portalSections';
import type { PortalApp, PortalCategory, PortalSection } from '@/lib/portalSections';

const page = usePage();

const open = ref(false);
const query = ref('');
const list = ref<HTMLElement | null>(null);

const sections = computed(() =>
    portalSections(
        (page.props.portalApps as PortalApp[] | undefined) ?? [],
        (page.props.portalCategories as PortalCategory[] | undefined) ?? [],
        query.value,
    ),
);

watch(open, (isOpen) => {
    if (isOpen) {
        query.value = '';
    }
});

function sectionLabel(section: PortalSection): string {
    if (section.kind === 'category') {
        return section.label ?? '';
    }

    return section.kind === 'live' ? 'Live' : 'In development';
}

// Typing a name and pressing Enter opens the first match.
function openFirstMatch(): void {
    if (query.value.trim() !== '') {
        list.value?.querySelector<HTMLAnchorElement>('a[href]')?.click();
    }
}

// On a touch screen, focusing the search field would bring up the keyboard
// over the apps.
function onOpenAutoFocus(event: Event): void {
    if (window.matchMedia('(pointer: coarse)').matches) {
        event.preventDefault();
    }
}
</script>

<template>
    <PopoverRoot v-model:open="open">
        <PopoverTrigger
            class="text-muted-foreground hover:bg-muted hover:text-foreground flex size-8 items-center justify-center rounded-lg"
            aria-label="Switch app"
        >
            <LayoutGrid class="size-4" />
        </PopoverTrigger>

        <PopoverPortal>
            <PopoverContent
                :side-offset="4"
                align="end"
                :collision-padding="8"
                aria-label="Your apps"
                class="border-border bg-popover text-popover-foreground z-50 flex max-h-(--reka-popover-content-available-height) w-[26rem] max-w-[calc(100vw-1rem)] flex-col overflow-hidden rounded-xl border p-0 shadow-md outline-none"
                data-test="portal-switcher"
                @open-auto-focus="onOpenAutoFocus"
            >
                <label class="border-border flex shrink-0 items-center gap-2 border-b px-3">
                    <Search class="text-muted-foreground size-4 shrink-0" />
                    <input
                        v-model="query"
                        type="text"
                        autocomplete="off"
                        class="placeholder:text-muted-foreground h-10 w-full bg-transparent text-base outline-none md:text-sm"
                        placeholder="Search apps"
                        aria-label="Search apps"
                        @keydown.enter.prevent="openFirstMatch"
                    />
                </label>

                <p v-if="sections.length === 0" class="text-muted-foreground py-8 text-center text-sm">
                    {{ query.trim() ? 'No app with that name.' : 'No other apps available.' }}
                </p>

                <div v-else ref="list" class="min-h-0 space-y-3 overflow-y-auto overscroll-contain p-2">
                    <section v-for="section in sections" :key="section.key" :aria-label="sectionLabel(section)">
                        <h3 class="text-muted-foreground px-2 py-1 text-xs font-medium">
                            {{ sectionLabel(section) }}
                        </h3>

                        <div class="grid grid-cols-3 gap-1 sm:grid-cols-4">
                            <component
                                :is="app.current ? 'div' : 'a'"
                                v-for="app in section.apps"
                                :key="app.slug"
                                :href="app.current ? undefined : app.launch_url"
                                :aria-current="app.current ? 'page' : undefined"
                                :title="app.current ? 'You are here' : undefined"
                                class="flex min-w-0 flex-col items-center gap-1.5 rounded-md p-2 text-center outline-none"
                                :class="
                                    app.current ? 'bg-muted cursor-default' : 'hover:bg-muted focus-visible:ring-ring focus-visible:ring-2'
                                "
                            >
                                <AppIcon :launch-url="app.launch_url" :initials="app.initials" :accent="app.accent" />
                                <span class="w-full truncate text-xs">{{ app.name }}</span>
                            </component>
                        </div>
                    </section>
                </div>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
