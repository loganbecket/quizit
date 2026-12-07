import { dashboard } from '@/routes';
import { show as showCourse } from '@/routes/courses';
import { show as showSet } from '@/routes/sets';
import type { BreadcrumbItem, DeckInfo, StudySet } from '@/types';

export const libraryCrumb: BreadcrumbItem = {
    title: 'Library',
    href: dashboard(),
};

/**
 * Breadcrumbs for a page about a set: Library, its course if it has one, the set,
 * then any extra crumbs for the page itself.
 */
export function setCrumbs(
    studySet: StudySet,
    ...extra: BreadcrumbItem[]
): BreadcrumbItem[] {
    return [
        libraryCrumb,
        ...(studySet.course
            ? [
                  {
                      title: studySet.course.name,
                      href: showCourse(studySet.course.id),
                  },
              ]
            : []),
        { title: studySet.title, href: showSet(studySet.id) },
        ...extra,
    ];
}

/**
 * Breadcrumbs for a study page, such as flashcards or a test: the deck's own trail, then
 * the page.
 */
export function deckCrumbs(
    deck: DeckInfo,
    ...extra: BreadcrumbItem[]
): BreadcrumbItem[] {
    return [...deck.breadcrumbs, ...extra];
}
