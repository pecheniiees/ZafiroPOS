import { Ruler } from 'lucide-react';
import { BusinessModulePage } from '@/components/business-module-page';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

const sizeRows = [
    { size: 'XS', bust: '80-84', waist: '60-64', hips: '86-90', stock: 36 },
    { size: 'S', bust: '84-88', waist: '64-68', hips: '90-94', stock: 58 },
    { size: 'M', bust: '88-92', waist: '68-72', hips: '94-98', stock: 61 },
    { size: 'L', bust: '92-96', waist: '72-76', hips: '98-102', stock: 44 },
    { size: 'XL', bust: '96-102', waist: '76-82', hips: '102-108', stock: 19 },
];

export default function ClothingSizes() {
    return (
        <BusinessModulePage
            title="Размерные сетки"
            description="Размеры, параметры посадки и распределение остатков по ростовкам."
            badge="Магазин одежды"
            metrics={[
                {
                    label: 'Сеток',
                    value: '5',
                    detail: 'Женская, мужская и детская',
                },
                {
                    label: 'Размеров',
                    value: '18',
                    detail: 'Во всех активных сетках',
                },
                {
                    label: 'Самый ходовой',
                    value: 'M',
                    detail: 'По продажам месяца',
                },
                {
                    label: 'Дефицит',
                    value: 'XL',
                    detail: 'Ниже планового остатка',
                },
            ]}
        >
            <Card className="border">
                <CardHeader>
                    <div className="flex items-center gap-2">
                        <Ruler className="size-4 text-muted-foreground" />
                        <CardTitle className="text-base">
                            Женская базовая сетка
                        </CardTitle>
                    </div>
                </CardHeader>
                <CardContent className="overflow-x-auto">
                    <table className="w-full min-w-[720px] text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3">Размер</th>
                                <th className="px-4 py-3">Грудь</th>
                                <th className="px-4 py-3">Талия</th>
                                <th className="px-4 py-3">Бедра</th>
                                <th className="px-4 py-3 text-right">
                                    Остаток
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {sizeRows.map((row) => (
                                <tr
                                    key={row.size}
                                    className="border-b last:border-0"
                                >
                                    <td className="px-4 py-3 font-semibold">
                                        {row.size}
                                    </td>
                                    <td className="px-4 py-3">{row.bust}</td>
                                    <td className="px-4 py-3">{row.waist}</td>
                                    <td className="px-4 py-3">{row.hips}</td>
                                    <td className="px-4 py-3 text-right">
                                        <Badge variant="secondary">
                                            {row.stock}
                                        </Badge>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </BusinessModulePage>
    );
}

ClothingSizes.layout = {
    breadcrumbs: [
        { title: 'Одежда', href: '/clothing/sizes' },
        { title: 'Размеры', href: '/clothing/sizes' },
    ],
};
