import { usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { api, PageBody, PageHeader, StatusBadge, useTrans } from '@core';
import type { ApiResponse, Theme, ThemeColors } from '@core';
import { applyTheme, contrast } from '@core/lib/theme';

const COLORS = ['primary', 'secondary', 'accent', 'sidebar'] as const;
const PAGE_BACKGROUND = { light: '#ffffff', dark: '#111620' };

export default function Branding() {
    const { t } = useTrans();
    const { theme: initial } = usePage().props;
    const [theme, setTheme] = useState<Theme>(initial);
    const [saving, setSaving] = useState(false);
    const saved = useRef(initial);

    useEffect(() => applyTheme(theme), [theme]);
    // Leaving without saving puts the saved colours back.
    useEffect(() => () => applyTheme(saved.current), []);

    const setColor = (
        mode: 'light' | 'dark',
        name: keyof ThemeColors,
        value: string,
    ) =>
        setTheme((current) => ({
            ...current,
            [mode]: { ...current[mode], [name]: value },
        }));

    const send = async (method: 'PUT' | 'DELETE') => {
        setSaving(true);

        try {
            const response = await api<ApiResponse<Theme>>(
                method,
                'settings/theme',
                method === 'PUT' ? theme : undefined,
            );
            saved.current = response.data;
            setTheme(response.data);
            toast.success(response.message);
        } catch {
            toast.error(t('core.errors.generic'));
        } finally {
            setSaving(false);
        }
    };

    return (
        <PageBody>
            <PageHeader
                title={t('core.theme.title')}
                description={t('core.theme.description')}
                actions={
                    <>
                        <Button
                            variant="outline"
                            disabled={saving}
                            onClick={() => send('DELETE')}
                        >
                            {t('core.reset')}
                        </Button>
                        <Button disabled={saving} onClick={() => send('PUT')}>
                            {t('core.save')}
                        </Button>
                    </>
                }
            />

            <div className="grid gap-6 lg:grid-cols-2">
                {(['light', 'dark'] as const).map((mode) => (
                    <fieldset
                        key={mode}
                        className="space-y-4 rounded-xl border bg-card p-5 shadow-sm"
                    >
                        <legend className="float-left mb-2 w-full font-semibold">
                            {t(`core.theme.${mode}`)}
                        </legend>
                        {COLORS.map((name) => (
                            <div key={name} className="clear-both space-y-1">
                                <div className="flex items-center justify-between gap-3">
                                    <Label htmlFor={`${mode}-${name}`}>
                                        {t(`core.theme.${name}`)}
                                    </Label>
                                    <span className="flex items-center gap-3">
                                        <code className="text-xs text-muted-foreground uppercase">
                                            {theme[mode][name]}
                                        </code>
                                        <input
                                            id={`${mode}-${name}`}
                                            type="color"
                                            className="h-9 w-14 cursor-pointer rounded-md border bg-transparent p-1"
                                            value={theme[mode][name]}
                                            onChange={(e) =>
                                                setColor(
                                                    mode,
                                                    name,
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </span>
                                </div>
                                {name === 'primary' &&
                                    contrast(
                                        theme[mode][name],
                                        PAGE_BACKGROUND[mode],
                                    ) < 4.5 && (
                                        <p className="text-xs text-warning">
                                            {t('core.theme.contrast')}
                                        </p>
                                    )}
                            </div>
                        ))}
                    </fieldset>
                ))}
            </div>

            <div className="grid gap-6 rounded-xl border bg-card p-5 shadow-sm sm:grid-cols-2">
                <div className="space-y-2">
                    <Label htmlFor="radius">{t('core.theme.radius')}</Label>
                    <input
                        id="radius"
                        type="range"
                        min={0}
                        max={1.5}
                        step={0.125}
                        className="w-full accent-primary"
                        value={theme.radius}
                        onChange={(e) =>
                            setTheme({
                                ...theme,
                                radius: Number(e.target.value),
                            })
                        }
                    />
                </div>
                <div className="space-y-2">
                    <Label htmlFor="font-size">
                        {t('core.theme.font_size')}
                    </Label>
                    <select
                        id="font-size"
                        className="w-full rounded-md border border-input bg-card px-3 py-2 text-sm"
                        value={theme.font_size}
                        onChange={(e) =>
                            setTheme({
                                ...theme,
                                font_size: e.target.value as Theme['font_size'],
                            })
                        }
                    >
                        {(['small', 'medium', 'large'] as const).map((size) => (
                            <option key={size} value={size}>
                                {t(`core.theme.${size}`)}
                            </option>
                        ))}
                    </select>
                </div>
            </div>

            <section className="space-y-4 rounded-xl border bg-card p-5 shadow-sm">
                <h2 className="font-semibold">{t('core.theme.preview')}</h2>
                <div className="flex flex-wrap items-center gap-3">
                    <Button>{t('core.theme.primary')}</Button>
                    <Button variant="secondary">
                        {t('core.theme.secondary')}
                    </Button>
                    <span className="rounded-md bg-highlight px-3 py-1.5 text-sm font-medium text-highlight-foreground">
                        {t('core.theme.accent')}
                    </span>
                    <StatusBadge status="active" />
                    <StatusBadge status="pending" />
                    <StatusBadge status="rejected" />
                </div>
                <p className="text-sm tabular-nums">{t('core.theme.sample')}</p>
            </section>
        </PageBody>
    );
}
