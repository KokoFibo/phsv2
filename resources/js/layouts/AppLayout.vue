<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import Avatar from 'primevue/avatar';
import Button from 'primevue/button';
import ConfirmDialog from 'primevue/confirmdialog';
import Drawer from 'primevue/drawer';
import Menu from 'primevue/menu';
import Toast from 'primevue/toast';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import BrandMark from '../components/BrandMark.vue';
import DateTimeLunar from '../components/DateTimeLunar.vue';
import LocaleSwitcher from '../components/LocaleSwitcher.vue';
import NavList from '../components/NavList.vue';
import ThemeToggle from '../components/ThemeToggle.vue';
import { useFlashToast } from '../composables/useFlashToast';
import { usePwa } from '../composables/usePwa';
import { useTheme } from '../composables/useTheme';

const { t } = useI18n();
const page = usePage();
const user = computed(() => page.props.auth.user);
const open = ref(false);
const userMenu = ref();

useFlashToast();
// take over the theme saved on the account once per page load; toggling afterwards is purely client-side
useTheme().adopt(user.value?.theme);

const { canInstall, install } = usePwa();
const menuItems = computed(() => [
    { label: t('nav.guide'), icon: 'pi pi-book', command: () => router.visit('/guide') },
    { label: t('nav.settings'), icon: 'pi pi-cog', command: () => router.visit('/settings') },
    { label: t('nav.install'), icon: 'pi pi-download', visible: canInstall.value, command: install },
    { separator: true },
    { label: t('auth.logout'), icon: 'pi pi-sign-out', command: () => router.post('/logout') },
]);

const current = computed(() => page.url.split('?')[0]);
const tabs = computed(() => [
    { href: '/dashboard', icon: 'pi-home', label: t('nav.dashboard') },
    { href: '/members', icon: 'pi-users', label: t('nav.members') },
    { href: '/settings', icon: 'pi-cog', label: t('nav.settings') },
]);
const tabActive = (h) => (h === '/members' ? current.value === '/members' : current.value.startsWith(h));
</script>

<template>
    <div class="min-h-screen min-w-0 lg:pl-64">
        <!-- Desktop sidebar -->
        <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col px-4 py-5 lg:flex" style="background: var(--app-side)">
            <Link href="/dashboard" class="mb-8 block px-2"><BrandMark light /></Link>
            <div class="-mx-1 flex-1 overflow-y-auto px-1"><NavList /></div>
            <div class="mt-4 flex items-center gap-3 border-t border-white/10 px-2 pt-4">
                <Avatar :label="user.initials" shape="circle" style="background: #f1b24a; color: #1d1d1a; font-weight: 600" />
                <div class="min-w-0 flex-1 leading-tight">
                    <div class="truncate text-sm font-medium text-white">{{ user.name }}</div>
                    <div class="truncate text-xs text-white/50">{{ user.role_label }}</div>
                </div>
            </div>
        </aside>

        <!-- Tablet / mobile drawer -->
        <Drawer v-model:visible="open" position="left" :show-close-icon="true" style="width: 18rem; background: var(--app-side); border: 0">
            <template #header><BrandMark light /></template>
            <NavList @navigate="open = false" />
        </Drawer>

        <!-- Top bar -->
        <header
            class="sticky top-0 z-20 flex h-14 items-center gap-2 border-b px-3 backdrop-blur sm:px-6 hairline"
            style="background: color-mix(in srgb, var(--app-bg), transparent 12%)"
        >
            <Button class="lg:!hidden" icon="pi pi-bars" text rounded severity="secondary" :aria-label="$t('nav.menu')" @click="open = true" />
            <Link href="/dashboard" class="flex items-center lg:hidden" aria-label="PHS"><img src="/images/Logo_PHS_200x200.png" alt="PHS" width="32" height="32" class="h-8 w-8 rounded-full bg-white object-contain" /></Link>
            <div class="flex-1" />
            <DateTimeLunar />
            <LocaleSwitcher />
            <ThemeToggle />
            <button
                class="ml-1 flex items-center gap-2 rounded-full py-1 pl-1 pr-2 transition hover:bg-black/5 dark:hover:bg-white/5"
                :aria-label="$t('nav.account')"
                aria-haspopup="true"
                @click="userMenu.toggle($event)"
            >
                <Avatar :label="user.initials" shape="circle" size="normal" />
                <span class="hidden text-sm font-medium sm:block">{{ user.name }}</span>
                <i class="pi pi-angle-down hidden text-xs muted sm:block" />
            </button>
            <Menu ref="userMenu" :model="menuItems" popup />
        </header>

        <main class="mx-auto w-full min-w-0 max-w-[1400px] px-3 pb-28 pt-5 sm:px-6 lg:pb-10">
            <slot />
        </main>

        <!-- Mobile bottom navigation -->
        <nav class="safe-bottom fixed inset-x-0 bottom-0 z-30 border-t md:hidden hairline" style="background: var(--app-card)" :aria-label="$t('nav.main')">
            <ul class="grid grid-cols-3">
                <li v-for="tb in tabs" :key="tb.href" class="flex justify-center">
                    <Link
                        :href="tb.href"
                        class="flex w-full flex-col items-center gap-0.5 py-2 text-[11px] font-medium"
                        :class="tabActive(tb.href) ? 'text-[var(--p-primary-color)]' : 'muted'"
                    >
                        <i class="pi text-lg" :class="tb.icon" />
                        <span>{{ tb.label }}</span>
                    </Link>
                </li>
            </ul>
        </nav>

        <Toast position="top-right" />
        <ConfirmDialog />
    </div>
</template>
