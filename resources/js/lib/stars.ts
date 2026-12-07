import { postJson } from '@/lib/http';
import { store } from '@/routes/stars';

/**
 * Star or unstar terms by their deck keys, such as "c12" or "v5". Returns false when the
 * server did not save the change.
 */
export async function saveStars(
    items: string[],
    starred: boolean,
): Promise<boolean> {
    try {
        await postJson(store.url(), { items, starred });

        return true;
    } catch {
        return false;
    }
}
