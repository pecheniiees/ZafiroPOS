import { Head, Link, useForm } from '@inertiajs/react';
import { MessageCircle, Phone, Send } from 'lucide-react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Conversation = { id: number; wa_id: string; customer_name: string | null; last_message_at: string | null; preview: string | null };
type Message = { id: number; type: string; direction: string; status: string | null; body: string | null; media_url: string | null; file_name: string | null; mime_type: string | null; sent_at: string | null };
type Selected = { id: number; wa_id: string; customer_name: string | null; messages: Message[] };

export default function WhatsappInbox({ configured, conversations, selected }: { configured: boolean; conversations: Conversation[]; selected: Selected | null }) {
    const form = useForm({ message: '' });
    const send = (event: FormEvent) => {
        event.preventDefault();
        if (!selected || !form.data.message.trim()) return;
        form.post(`/whatsapp/${selected.id}/messages`, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return <>
        <Head title="WhatsApp" />
        <div className="flex h-[calc(100vh-6rem)] min-h-[560px] flex-col gap-4 p-4">
            <div><h1 className="flex items-center gap-2 text-2xl font-semibold"><MessageCircle className="size-6 text-green-600" />WhatsApp</h1><p className="text-sm text-muted-foreground">Сообщения клиентов через WhatsApp Gateway</p></div>
            {!configured && <div className="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:bg-amber-950/30 dark:text-amber-200">WhatsApp Gateway ещё не подключён. <Link href="/settings/whatsapp" className="font-medium underline">Открыть настройки</Link>.</div>}
            <div className="grid min-h-0 flex-1 overflow-hidden rounded-xl border bg-card md:grid-cols-[320px_1fr]">
                <aside className="overflow-y-auto border-b md:border-r md:border-b-0">
                    {conversations.length === 0 && <div className="p-6 text-center text-sm text-muted-foreground">Сообщений пока нет</div>}
                    {conversations.map((conversation) => <Link key={conversation.id} href={`/whatsapp?conversation=${conversation.id}`} preserveScroll className={`block border-b p-4 transition-colors hover:bg-muted/60 ${selected?.id === conversation.id ? 'bg-muted' : ''}`}><div className="flex items-center justify-between gap-2"><span className="truncate font-medium">{conversation.customer_name || conversation.wa_id}</span><span className="shrink-0 text-xs text-muted-foreground">{conversation.last_message_at}</span></div><div className="mt-1 truncate text-sm text-muted-foreground">{conversation.preview || 'Вложение'}</div></Link>)}
                </aside>
                <section className="flex min-h-0 flex-col">
                    {selected ? <>
                        <header className="border-b p-4"><div className="font-semibold">{selected.customer_name || selected.wa_id}</div><div className="flex items-center gap-1 text-xs text-muted-foreground"><Phone className="size-3" />+{selected.wa_id}</div></header>
                        <div className="flex-1 space-y-3 overflow-y-auto bg-muted/20 p-4">{selected.messages.map((message) => <div key={message.id} className={`max-w-[80%] rounded-xl border px-4 py-3 shadow-sm ${message.direction === 'outgoing' ? 'ml-auto rounded-tr-sm bg-green-50 dark:bg-green-950/30' : 'rounded-tl-sm bg-background'}`}><MessageContent message={message} /><div className="mt-1 flex justify-end gap-2 text-[11px] text-muted-foreground"><span>{message.status}</span><span>{message.sent_at}</span></div></div>)}</div>
                        <form onSubmit={send} className="flex gap-2 border-t p-3"><Input value={form.data.message} onChange={(e) => form.setData('message', e.target.value)} placeholder="Введите сообщение" disabled={!configured || form.processing} /><Button type="submit" disabled={!configured || form.processing || !form.data.message.trim()}><Send className="size-4" />Отправить</Button></form>
                    </> : <div className="flex flex-1 items-center justify-center text-sm text-muted-foreground">Выберите диалог</div>}
                </section>
            </div>
        </div>
    </>;
}

function MessageContent({ message }: { message: Message }) {
    if (message.media_url && (message.type === 'image' || message.type === 'sticker')) return <><a href={message.media_url} target="_blank" rel="noreferrer"><img src={message.media_url} alt={message.file_name || message.type} className="max-h-80 max-w-full rounded-lg object-contain" /></a>{message.body && message.body !== `[${message.type}]` && <p className="mt-2 whitespace-pre-wrap text-sm">{message.body}</p>}</>;
    if (message.media_url && message.type === 'video') return <video src={message.media_url} controls className="max-h-80 max-w-full rounded-lg" />;
    if (message.media_url && message.type === 'audio') return <audio src={message.media_url} controls className="max-w-full" />;
    if (message.media_url) return <a href={message.media_url} target="_blank" rel="noreferrer" className="text-sm font-medium text-blue-600 underline">{message.file_name || 'Скачать файл'}</a>;
    return <p className="whitespace-pre-wrap text-sm">{message.body || `[${message.type}]`}</p>;
}

WhatsappInbox.layout = { breadcrumbs: [{ title: 'WhatsApp', href: '/whatsapp' }] };
