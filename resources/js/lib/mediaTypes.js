/** Media Centre post types (keys match MediaPostResource::TYPES) → English labels, translated with t(). */
export const MEDIA_TYPES = {
    news: 'News',
    announcement: 'Announcements',
    article: 'Articles',
    video: 'Videos',
    gallery: 'Galleries',
};

const SINGULAR = { news: 'News', announcement: 'Announcement', article: 'Article', video: 'Video', gallery: 'Gallery' };

/** Singular label for a badge; unknown types fall back to "News". */
export function mediaTypeLabel(type) {
    return SINGULAR[type] ?? 'News';
}

/** Plural label for a filter chip. */
export function mediaTypePlural(type) {
    return MEDIA_TYPES[type] ?? 'News';
}
