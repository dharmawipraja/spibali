import { defineCollection, z } from 'astro:content';
import { glob } from 'astro/loaders';

const json = (base: string) => glob({ pattern: '*.json', base });

const settings = defineCollection({
  loader: json('./src/content/settings'),
  schema: z.object({
    phone: z.string(), whatsapp: z.string(), email: z.string().email(),
    address: z.string(), address2: z.string(), mapsUrl: z.string().url(),
    instagram: z.string().url(), facebook: z.string().url(), tiktok: z.string().url(),
    brosurUrl: z.string().url(),
    discountHeadline: z.string(), discountCta: z.string(),
  }),
});

const pages = defineCollection({
  loader: json('./src/content/pages'),
  schema: z.object({
    title: z.string(), description: z.string(),
    heroTitle: z.string(), heroSubtitle: z.string().optional(),
    intro: z.string().optional(),
    sections: z.array(z.object({ heading: z.string(), body: z.string(), mapQuery: z.string().optional() })).default([]),
  }),
});

const majors = defineCollection({
  loader: json('./src/content/majors'),
  schema: z.object({
    order: z.number(), name: z.string(), accreditation: z.string(),
    description: z.string(), careers: z.array(z.string()), image: z.string(),
  }),
});

const programs = defineCollection({
  loader: json('./src/content/programs'),
  schema: z.object({
    order: z.number(), kind: z.enum(['study', 'career']), name: z.string(),
    tagline: z.string().optional(),
    duration: z.string().optional(), description: z.string(),
    descriptionBefore: z.string().optional(),
    accreditationList: z.array(z.string()).optional(),
    descriptionAfter: z.string().optional(),
    highlights: z.array(z.string()).default([]), image: z.string().optional(),
  }),
});

const facilities = defineCollection({
  loader: json('./src/content/facilities'),
  schema: z.object({
    order: z.number(), name: z.string(), description: z.string(),
    gallery: z.array(z.string()),
  }),
});

const institutions = defineCollection({
  loader: json('./src/content/institutions'),
  schema: z.object({
    order: z.number(), name: z.string(), description: z.string(),
    logo: z.string(), bannerLogo: z.string().optional(),
    vision: z.string().optional(), mission: z.array(z.string()).default([]),
    visionMissionIntro: z.string().optional(), visionMissionHtml: z.string().optional(),
  }),
});

export const collections = { settings, pages, majors, programs, facilities, institutions };
