<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Building2, CalendarClock, ClipboardPen, FileText, LayoutGrid, Tags, Users } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as appointmentsIndex } from '@/routes/appointments';
import { edit as editClinic } from '@/routes/clinic';
import { index as formsIndex } from '@/routes/forms';
import { index as patientsIndex } from '@/routes/patients';
import { index as plansIndex } from '@/routes/plans';
import { index as proceduresIndex } from '@/routes/procedures';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Appointments',
        href: appointmentsIndex(),
        icon: CalendarClock,
    },
    {
        title: 'Treatment plans',
        href: plansIndex(),
        icon: FileText,
    },
    {
        title: 'Patients',
        href: patientsIndex(),
        icon: Users,
    },
    {
        title: 'Medical forms',
        href: formsIndex(),
        icon: ClipboardPen,
    },
    {
        title: 'Price list',
        href: proceduresIndex(),
        icon: Tags,
    },
    {
        title: 'Clinic',
        href: editClinic(),
        icon: Building2,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
