import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Metric = {
    label: string;
    value: string;
    detail: string;
};

type Props = {
    title: string;
    description: string;
    badge: string;
    metrics: Metric[];
    children: ReactNode;
};

export function BusinessModulePage({
    title,
    description,
    badge,
    metrics,
    children,
}: Props) {
    return (
        <>
            <Head title={title} />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-hidden p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <Heading title={title} description={description} />
                    <Badge variant="secondary">{badge}</Badge>
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    {metrics.map((metric) => (
                        <Card key={metric.label} className="border">
                            <CardHeader>
                                <div className="text-sm text-muted-foreground">
                                    {metric.label}
                                </div>
                                <CardTitle className="text-2xl">
                                    {metric.value}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <p className="text-sm text-muted-foreground">
                                    {metric.detail}
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                {children}
            </div>
        </>
    );
}
