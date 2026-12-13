export interface SitePlan {
    name: string;
    price: string;
    period: string;
    description: string;
    features: string[];
    cta: string;
    ctaHref: string;
    highlight: boolean;
}

export const sitePlans: SitePlan[] = [
    {
        name: 'Starter',
        price: 'Free',
        period: 'forever',
        description: 'For a single teacher or tiny pilot.',
        features: [
            'Up to 50 students',
            'Attendance and gradebook',
            'Parent portal',
            'Community support',
        ],
        cta: 'Start free',
        ctaHref: '/register-school',
        highlight: false,
    },
    {
        name: 'School',
        price: '$29',
        period: 'per month',
        description: 'For a whole school, billed monthly.',
        features: [
            'Unlimited students and staff',
            'AI quiz and essay tools',
            'Report cards and exports',
            'Priority email support',
        ],
        cta: 'Register your school',
        ctaHref: '/register-school',
        highlight: true,
    },
    {
        name: 'District',
        price: 'Custom',
        period: 'annual',
        description: 'For multi-school groups and large districts.',
        features: [
            'Everything in School',
            'Multi-school administration',
            'SSO and custom data terms',
            'Dedicated onboarding',
        ],
        cta: 'Contact us',
        ctaHref: '/contact',
        highlight: false,
    },
];

export interface SiteFaq {
    q: string;
    a: string;
}

export const siteFaqs: SiteFaq[] = [
    {
        q: 'How long does setup take?',
        a: 'Most schools are running in under an hour: create your school, set the academic year and terms, import students from CSV, and invite your staff. No IT department required.',
    },
    {
        q: 'Do parents need to install anything?',
        a: 'No. The parent and student portals work in any modern browser on phone, tablet, or desktop.',
    },
    {
        q: 'Is student data private and isolated per school?',
        a: 'Yes. Every school is a separate tenant — data is scoped to your school and never shared with other schools on the platform.',
    },
    {
        q: 'Can we move our data later?',
        a: 'Your students, grades, and attendance belong to you. Export report cards and attendance summaries as PDF at any time, and contact us for bulk data exports.',
    },
    {
        q: 'What do the AI tools actually do — and not do?',
        a: 'AI quiz generation drafts questions and an answer key; AI essay review returns rubric feedback. Both are suggestion tools for teachers — nothing is published or graded automatically.',
    },
    {
        q: 'Do you offer discounts for public or non-profit schools?',
        a: 'Yes — registered non-profit and public schools receive discounted School plans. Mention it when you contact us and we will set it up.',
    },
    {
        q: 'What happens to our data if we cancel?',
        a: 'Your data remains exportable for 30 days after cancellation. After that it is deleted permanently — we never sell or share school data.',
    },
    {
        q: 'Is there a mobile app?',
        a: 'ClassPilot is a responsive web app — it works great on phones and tablets without an app store download or update cycle.',
    },
];
