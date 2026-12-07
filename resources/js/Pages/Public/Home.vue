<script setup>
/**
 * Homepage. Section order, visibility and copy are managed in
 * InspireONE → Website Management → Homepage Sections (homepage_sections table).
 */
import AboutSection from '@/Components/home/AboutSection.vue';
import CoreBusinessSection from '@/Components/home/CoreBusinessSection.vue';
import DigitalSolutionsSection from '@/Components/home/DigitalSolutionsSection.vue';
import FeaturedProjectsSection from '@/Components/home/FeaturedProjectsSection.vue';
import FinalCtaSection from '@/Components/home/FinalCtaSection.vue';
import HeroSection from '@/Components/home/HeroSection.vue';
import HowWeWorkSection from '@/Components/home/HowWeWorkSection.vue';
import PartnerNetworkSection from '@/Components/home/PartnerNetworkSection.vue';
import UpcomingEventsSection from '@/Components/home/UpcomingEventsSection.vue';
import WhyChooseSection from '@/Components/home/WhyChooseSection.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    sections: { type: Array, required: true },
    divisions: { type: Array, default: () => [] },
    digitalDivision: { type: Object, default: null },
    projects: { type: Array, default: () => [] },
    events: { type: Array, default: () => [] },
    heroImage: { type: String, default: null },
    heroImageSrcset: { type: String, default: null },
    heroImageMobile: { type: String, default: null },
    consultationUrl: { type: String, default: null },
});

const registry = {
    hero: { component: HeroSection, props: () => ({ divisions: props.divisions, heroImage: props.heroImage, heroImageSrcset: props.heroImageSrcset, heroImageMobile: props.heroImageMobile }) },
    about: { component: AboutSection },
    core_business: { component: CoreBusinessSection, props: () => ({ divisions: props.divisions }) },
    digital_solutions: { component: DigitalSolutionsSection },
    how_we_work: { component: HowWeWorkSection },
    featured_projects: { component: FeaturedProjectsSection, props: () => ({ projects: props.projects }) },
    upcoming_events: { component: UpcomingEventsSection, props: () => ({ events: props.events }) },
    partner_network: { component: PartnerNetworkSection },
    why_choose: { component: WhyChooseSection },
    final_cta: { component: FinalCtaSection, props: () => ({ consultationUrl: props.consultationUrl }) },
};
</script>

<template>
    <PublicLayout>
        <template v-for="section in sections" :key="section.key">
            <component
                :is="registry[section.key].component"
                v-if="registry[section.key]"
                :section="section"
                v-bind="registry[section.key].props?.() ?? {}"
            />
        </template>
    </PublicLayout>
</template>
