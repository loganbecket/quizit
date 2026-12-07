export type ThemePreviewColors = {
    background: string;
    card: string;
    primary: string;
    accent: string;
    border: string;
    sidebar: string;
};

export type ThemeOption = {
    key: string;
    name: string;
    light: ThemePreviewColors;
    dark: ThemePreviewColors;
};

export type ThemeOptions = {
    presets: ThemeOption[];
    swatches: ThemeOption[];
};
