import { Head, useForm } from '@inertiajs/react';
import { Copy, Network, Save } from 'lucide-react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Settings = { gateway_url: string; has_gateway_api_key: boolean; gateway_webhook_secret: string; enabled: boolean; webhook_url: string };
type AtlasNumber = { configured: boolean; provider?: 'atlas_api' | 'green_api'; api_url?: string; instance_id?: string; phone?: string; has_token?: boolean; state?: string; provider_message?: string; error?: string };

export default function WhatsappSettings({ settings, atlasNumber, gatewayPublicUrl }: { settings: Settings; atlasNumber: AtlasNumber; gatewayPublicUrl: string }) {
    const form = useForm({ gateway_api_key: '', gateway_webhook_secret: settings.gateway_webhook_secret, enabled: settings.enabled });
    const atlasForm = useForm({ provider: atlasNumber.provider ?? 'atlas_api', api_url: atlasNumber.api_url ?? 'https://wa.atlas-ai.kz', instance_id: atlasNumber.instance_id ?? '', api_token: '', phone: atlasNumber.phone ?? '', public_url: gatewayPublicUrl ?? '' });
    const submit = (event: FormEvent<HTMLFormElement>) => { event.preventDefault(); form.patch('/settings/whatsapp', { preserveScroll: true }); };
    const connect = (event: FormEvent<HTMLFormElement>) => { event.preventDefault(); atlasForm.post('/settings/whatsapp/atlas-number', { preserveScroll: true }); };
    const copy = async (value: string) => { await navigator.clipboard.writeText(value); toast.success('Скопировано'); };

    return <>
        <Head title="Настройки WhatsApp Gateway" />
        <div className="space-y-6">
            <Heading variant="small" title="WhatsApp Gateway" description="Официальная интеграция через отдельный сервис WhatsApp Cloud API." />
            <Card>
                <CardHeader><CardTitle className="flex items-center gap-2 text-base"><Network className="size-5 text-green-600" />Подключение Gateway</CardTitle></CardHeader>
                <CardContent><form className="grid gap-5" onSubmit={submit}>
                    <ReadOnlyField label="Gateway URL" value={settings.gateway_url} copy={copy} />
                    <ReadOnlyField label="Webhook AtlasPOS" value={settings.webhook_url} copy={copy} />
                    <div className="grid gap-2"><Label htmlFor="gateway_api_key">API Key</Label><Input id="gateway_api_key" type="password" value={form.data.gateway_api_key} placeholder={settings.has_gateway_api_key ? 'Сохранён — оставьте пустым без изменений' : 'atlas_...'} onChange={(e) => form.setData('gateway_api_key', e.target.value)} /><InputError message={form.errors.gateway_api_key} /></div>
                    <div className="grid gap-2"><Label htmlFor="gateway_webhook_secret">Webhook Secret</Label><div className="flex gap-2"><Input id="gateway_webhook_secret" type="password" value={form.data.gateway_webhook_secret} onChange={(e) => form.setData('gateway_webhook_secret', e.target.value)} /><Button type="button" variant="outline" size="icon" onClick={() => copy(form.data.gateway_webhook_secret)}><Copy /></Button></div><InputError message={form.errors.gateway_webhook_secret} /><p className="text-xs text-muted-foreground">Тот же secret укажите при создании webhook клиента в Gateway.</p></div>
                    <label className="flex items-center gap-3 rounded-lg border p-4 text-sm"><Checkbox checked={form.data.enabled} onCheckedChange={(checked) => form.setData('enabled', checked === true)} /><span><span className="block font-medium">Интеграция включена</span><span className="text-muted-foreground">Принимать подписанные события от Gateway</span></span></label>
                    <div><Button type="submit" disabled={form.processing}><Save />Сохранить</Button></div>
                </form></CardContent>
            </Card>
            <Card>
                <CardHeader><CardTitle className="flex items-center gap-2 text-base"><Network className="size-5 text-green-600" />WhatsApp API провайдер</CardTitle></CardHeader>
                <CardContent><form className="grid gap-5" onSubmit={connect}>
                    <div className="rounded-lg border p-4 text-sm">
                        <span className="font-medium">Состояние: </span>
                        <span className={atlasNumber.state === 'authorized' ? 'text-green-600' : 'text-amber-600'}>
                            {atlasNumber.state ?? (atlasNumber.configured ? 'не удалось проверить' : 'не подключён')}
                        </span>
                        {(atlasNumber.provider_message || atlasNumber.error) && <p className="mt-1 text-destructive">{atlasNumber.provider_message || atlasNumber.error}</p>}
                    </div>
                    <div className="grid gap-2"><Label htmlFor="provider">Провайдер</Label><select id="provider" className="h-9 rounded-md border bg-transparent px-3 text-sm" value={atlasForm.data.provider} onChange={(e) => { const provider = e.target.value as 'atlas_api' | 'green_api'; atlasForm.setData((data) => ({ ...data, provider, api_url: provider === 'green_api' ? 'https://api.green-api.com' : 'https://wa.atlas-ai.kz' })); }}><option value="atlas_api">ATLAS-API</option><option value="green_api">Green API</option></select><InputError message={atlasForm.errors.provider} /></div>
                    <div className="grid gap-2"><Label htmlFor="api_url">apiUrl из кабинета провайдера</Label><Input id="api_url" value={atlasForm.data.api_url} placeholder="https://api.green-api.com" onChange={(e) => atlasForm.setData('api_url', e.target.value)} /><InputError message={atlasForm.errors.api_url} /></div>
                    <div className="grid gap-2"><Label htmlFor="instance_id">idInstance</Label><Input id="instance_id" value={atlasForm.data.instance_id} placeholder="229048760616" onChange={(e) => atlasForm.setData('instance_id', e.target.value)} /><InputError message={atlasForm.errors.instance_id} /></div>
                    <div className="grid gap-2"><Label htmlFor="api_token">apiTokenInstance</Label><Input id="api_token" type="password" value={atlasForm.data.api_token} placeholder={atlasNumber.has_token ? 'Сохранён — оставьте пустым без изменений' : 'Вставьте токен инстанса'} onChange={(e) => atlasForm.setData('api_token', e.target.value)} /><InputError message={atlasForm.errors.api_token} /></div>
                    <div className="grid gap-2"><Label htmlFor="atlas_phone">Номер WhatsApp</Label><Input id="atlas_phone" value={atlasForm.data.phone} placeholder="77000880689" onChange={(e) => atlasForm.setData('phone', e.target.value.replace(/\D/g, ''))} /><InputError message={atlasForm.errors.phone} /></div>
                    <div className="grid gap-2"><Label htmlFor="public_url">Публичный URL Gateway (ngrok)</Label><Input id="public_url" value={atlasForm.data.public_url} placeholder="https://example.ngrok-free.dev" onChange={(e) => atlasForm.setData('public_url', e.target.value)} /><InputError message={atlasForm.errors.public_url} /></div>
                    <InputError message={(atlasForm.errors as Record<string, string>).atlas_connection} />
                    <p className="text-xs text-muted-foreground">При подключении Gateway автоматически установит webhook и включит события входящих сообщений и статусов.</p>
                    <div><Button type="submit" disabled={atlasForm.processing}><Network />{atlasNumber.configured ? 'Обновить и проверить' : 'Подключить инстанс'}</Button></div>
                </form></CardContent>
            </Card>
        </div>
    </>;
}

function ReadOnlyField({ label, value, copy }: { label: string; value: string; copy: (value: string) => void }) {
    return <div className="grid gap-2"><Label>{label}</Label><div className="flex gap-2"><Input value={value} readOnly /><Button type="button" variant="outline" size="icon" onClick={() => copy(value)}><Copy /></Button></div></div>;
}

WhatsappSettings.layout = { breadcrumbs: [{ title: 'Настройки', href: '/settings/whatsapp' }, { title: 'WhatsApp', href: '/settings/whatsapp' }] };
