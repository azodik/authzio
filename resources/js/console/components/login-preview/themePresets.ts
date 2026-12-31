import type { LoginThemePreset } from '@/types';

type PresetTokens = {
    ink: { light: string; dark: string };
    muted: { light: string; dark: string };
    faint: { light: string; dark: string };
    paper: { light: string; dark: string };
    line: { light: string; dark: string };
    field: { light: string; dark: string };
    danger: { light: string; dark: string };
    ok: { light: string; dark: string };
};

export type LoginThemePresetOption = {
    value: LoginThemePreset;
    label: string;
    swatch: readonly [string, string];
    primary: string;
    primaryDark: string;
    background: string;
    backgroundDark: string;
    tokens: PresetTokens;
};

export const loginThemePresets = [
    {
        value: 'azodik',
        label: 'Azodik',
        swatch: ['#0f766e', '#f8fafc'],
        primary: '#0F766E',
        primaryDark: '#14E3C7',
        background: '#F8FAFC',
        backgroundDark: '#0B1116',
        tokens: {
            ink: { light: '#0F172A', dark: '#F8FAFC' },
            muted: { light: '#64748B', dark: '#94A3B8' },
            faint: { light: '#94A3B8', dark: '#64748B' },
            paper: { light: '#FFFFFF', dark: '#121A22' },
            line: { light: '#E2E8F0', dark: '#26313C' },
            field: { light: '#FFFFFF', dark: '#0B1116' },
            danger: { light: '#B91C1C', dark: '#F87171' },
            ok: { light: '#047857', dark: '#4ADE80' },
        },
    },
    {
        value: 'midnight',
        label: 'Midnight',
        swatch: ['#6366f1', '#f6f7ff'],
        primary: '#6366F1',
        primaryDark: '#818CF8',
        background: '#F6F7FF',
        backgroundDark: '#090C18',
        tokens: {
            ink: { light: '#11152F', dark: '#F4F6FF' },
            muted: { light: '#5B608A', dark: '#9AA3C7' },
            faint: { light: '#8B92C4', dark: '#7F88B3' },
            paper: { light: '#FFFFFF', dark: '#11162A' },
            line: { light: '#E0E3F5', dark: '#222A49' },
            field: { light: '#F6F7FF', dark: '#171D35' },
            danger: { light: '#DC2626', dark: '#F87171' },
            ok: { light: '#047857', dark: '#4ADE80' },
        },
    },
    {
        value: 'ocean',
        label: 'Ocean',
        swatch: ['#0284c7', '#f3f9ff'],
        primary: '#0284C7',
        primaryDark: '#38BDF8',
        background: '#F3F9FF',
        backgroundDark: '#06131A',
        tokens: {
            ink: { light: '#082032', dark: '#F0F9FF' },
            muted: { light: '#4D6980', dark: '#93B4C6' },
            faint: { light: '#7FA0B3', dark: '#7FA0B3' },
            paper: { light: '#FFFFFF', dark: '#0C202B' },
            line: { light: '#D7E6F5', dark: '#173847' },
            field: { light: '#F3F9FF', dark: '#112B37' },
            danger: { light: '#DC2626', dark: '#F87171' },
            ok: { light: '#047857', dark: '#4ADE80' },
        },
    },
    {
        value: 'forest',
        label: 'Forest',
        swatch: ['#059669', '#f3faf5'],
        primary: '#059669',
        primaryDark: '#34D399',
        background: '#F3FAF5',
        backgroundDark: '#07130D',
        tokens: {
            ink: { light: '#0B2417', dark: '#F0FDF4' },
            muted: { light: '#4A6B5A', dark: '#93B4A2' },
            faint: { light: '#7DA08E', dark: '#7DA08E' },
            paper: { light: '#FFFFFF', dark: '#0E2118' },
            line: { light: '#D5E8DB', dark: '#1B3A2A' },
            field: { light: '#F3FAF5', dark: '#122B1F' },
            danger: { light: '#DC2626', dark: '#F87171' },
            ok: { light: '#047857', dark: '#4ADE80' },
        },
    },
    {
        value: 'sunset',
        label: 'Sunset',
        swatch: ['#ea580c', '#fffaf5'],
        primary: '#EA580C',
        primaryDark: '#FB923C',
        background: '#FFFAF5',
        backgroundDark: '#160C07',
        tokens: {
            ink: { light: '#2A1308', dark: '#FFF7ED' },
            muted: { light: '#7C5A47', dark: '#B99786' },
            faint: { light: '#A98470', dark: '#A98470' },
            paper: { light: '#FFFFFF', dark: '#24140C' },
            line: { light: '#F3DFCF', dark: '#3D2416' },
            field: { light: '#FFFAF5', dark: '#2B180E' },
            danger: { light: '#DC2626', dark: '#F87171' },
            ok: { light: '#047857', dark: '#4ADE80' },
        },
    },
    {
        value: 'rose',
        label: 'Rose',
        swatch: ['#db2777', '#fff7fb'],
        primary: '#DB2777',
        primaryDark: '#F472B6',
        background: '#FFF7FB',
        backgroundDark: '#160A10',
        tokens: {
            ink: { light: '#2B0B1A', dark: '#FDF2F8' },
            muted: { light: '#7D5364', dark: '#B990A3' },
            faint: { light: '#A27E8E', dark: '#A27E8E' },
            paper: { light: '#FFFFFF', dark: '#241019' },
            line: { light: '#F3D9E5', dark: '#3D1D2D' },
            field: { light: '#FFF7FB', dark: '#2B131E' },
            danger: { light: '#DC2626', dark: '#F87171' },
            ok: { light: '#047857', dark: '#4ADE80' },
        },
    },
    {
        value: 'mono',
        label: 'Mono',
        swatch: ['#3f3f46', '#fafafa'],
        primary: '#3F3F46',
        primaryDark: '#FAFAFA',
        background: '#FAFAFA',
        backgroundDark: '#09090B',
        tokens: {
            ink: { light: '#09090B', dark: '#FAFAFA' },
            muted: { light: '#71717A', dark: '#A1A1AA' },
            faint: { light: '#A1A1AA', dark: '#71717A' },
            paper: { light: '#FFFFFF', dark: '#18181B' },
            line: { light: '#E4E4E7', dark: '#2A2A2E' },
            field: { light: '#FAFAFA', dark: '#1F1F23' },
            danger: { light: '#DC2626', dark: '#F87171' },
            ok: { light: '#047857', dark: '#4ADE80' },
        },
    },
] as const satisfies readonly LoginThemePresetOption[];

export function findLoginThemePreset(value: LoginThemePreset): LoginThemePresetOption {
    return loginThemePresets.find((preset) => preset.value === value) ?? loginThemePresets[0];
}
