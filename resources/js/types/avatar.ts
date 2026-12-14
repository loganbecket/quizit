/**
 * The choices that make up a user's avatar. The server always sends a full set: a user who
 * has not made an avatar yet gets one picked for them.
 */
export type AvatarChoices = {
    hair: string;
    hairColor: string;
    skin: string;
    eyes: string;
    eyebrows: string;
    mouth: string;
    glasses: string;
    glassesColor: string;
    hat: string;
    hatColor: string;
    clothes: string;
    clothesColor: string;
    shirtPicture: string;
    decorations: string[];
    background: string;
};

export type AvatarPart = keyof AvatarChoices;

export type AvatarChoice = {
    key: string;
    name: string;
};

/**
 * The choices for each part of an avatar, from the server. Color parts use the color
 * itself as the key, such as "#ff488e".
 */
export type AvatarOptions = Record<AvatarPart, AvatarChoice[]>;
