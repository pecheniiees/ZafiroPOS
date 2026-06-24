import { router, useForm } from '@inertiajs/react';
import {
    Armchair,
    Banknote,
    Check,
    CreditCard,
    Map,
    Minus,
    Pencil,
    Plus,
    Search,
    ShoppingCart,
    Trash2,
} from 'lucide-react';
import type {
    CSSProperties,
    FormEvent,
    PointerEvent as ReactPointerEvent,
} from 'react';
import { useMemo, useRef, useState } from 'react';
import { BusinessModulePage } from '@/components/business-module-page';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';

type CafeTableStatus = 'available' | 'occupied' | 'reserved';
type CafeTableShape = 'round' | 'oval';

type Metric = {
    label: string;
    value: string;
    detail: string;
};

type SelectOption<T extends string> = {
    value: T;
    label: string;
};

type PaymentMethod = 'cash' | 'card';

type Product = {
    id: number;
    name: string;
    barcode: string;
    image_url: string | null;
    quantity: number;
    sale_price: number;
};

type CartLine = {
    product: Product;
    quantity: number;
};

type CafeTable = {
    id: number;
    name: string;
    zone: string;
    seats: number;
    status: CafeTableStatus;
    status_label: string;
    shape: CafeTableShape;
    shape_label: string;
    x_position: number;
    y_position: number;
    sort_order: number;
};

type CafeTableFormData = {
    name: string;
    zone: string;
    seats: string;
    status: CafeTableStatus;
    shape: CafeTableShape;
    x_position: string;
    y_position: string;
};

type TableOrderFormData = {
    payment_method: PaymentMethod;
    paid_amount: string;
    items: {
        id: number;
        quantity: number;
    }[];
};

type Props = {
    tables: CafeTable[];
    metrics: Metric[];
    zones: string[];
    statusOptions: SelectOption<CafeTableStatus>[];
    shapeOptions: SelectOption<CafeTableShape>[];
    currentShift: {
        id: number;
        opened_at: string;
    } | null;
    products: Product[];
    canManage: boolean;
};

type SetTableData = (data: CafeTableFormData) => void;

type TableFormErrors = Partial<Record<keyof CafeTableFormData, string>>;

type TablePosition = Pick<CafeTable, 'x_position' | 'y_position'>;

type EditMode = 'status' | 'map';

type DragState = {
    tableId: number;
    pointerId: number;
    offsetX: number;
    offsetY: number;
    startClientX: number;
    startClientY: number;
    moved: boolean;
};

const defaultZones = ['Основной зал', 'Бар', 'VIP', 'Летняя терраса'];
const dragMoveThreshold = 4;
const amountFormatter = new Intl.NumberFormat('ru-RU', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

function formatAmount(value: number): string {
    return amountFormatter.format(value);
}

function paymentLabel(paymentMethod: PaymentMethod): string {
    return paymentMethod === 'cash' ? 'Наличные' : 'Карта';
}

function statusSurfaceClass(status: CafeTableStatus): string {
    if (status === 'occupied') {
        return 'border-red-500 bg-red-100 text-red-950 dark:border-red-500/70 dark:bg-red-950/50 dark:text-red-100';
    }

    if (status === 'reserved') {
        return 'border-amber-500 bg-amber-100 text-amber-950 dark:border-amber-500/70 dark:bg-amber-950/50 dark:text-amber-100';
    }

    return 'border-emerald-500 bg-emerald-100 text-emerald-950 dark:border-emerald-500/70 dark:bg-emerald-950/50 dark:text-emerald-100';
}

function statusBadgeClass(status: CafeTableStatus): string {
    if (status === 'occupied') {
        return 'border-red-200 text-red-700 dark:border-red-900/60 dark:text-red-300';
    }

    if (status === 'reserved') {
        return 'border-amber-200 text-amber-700 dark:border-amber-900/60 dark:text-amber-300';
    }

    return 'border-emerald-200 text-emerald-700 dark:border-emerald-900/60 dark:text-emerald-300';
}

function defaultPosition(
    index: number,
): Pick<CafeTableFormData, 'x_position' | 'y_position'> {
    const column = index % 4;
    const row = Math.floor(index / 4) % 4;

    return {
        x_position: String(Math.min(84, 18 + column * 22)),
        y_position: String(Math.min(82, 22 + row * 18)),
    };
}

function nextTableData(
    tables: CafeTable[],
    zones: string[],
): CafeTableFormData {
    return {
        name: `T${tables.length + 1}`,
        zone: zones[0] ?? defaultZones[0],
        seats: '4',
        status: 'available',
        shape: 'round',
        ...defaultPosition(tables.length),
    };
}

function chairStyle(
    index: number,
    count: number,
    shape: CafeTableShape,
): CSSProperties {
    const angle = -Math.PI / 2 + (index / count) * Math.PI * 2;
    const radiusX = shape === 'oval' ? 46 : 42;
    const radiusY = shape === 'oval' ? 38 : 42;

    return {
        left: `${50 + Math.cos(angle) * radiusX}%`,
        top: `${50 + Math.sin(angle) * radiusY}%`,
        transform: `translate(-50%, -50%) rotate(${angle + Math.PI / 2}rad)`,
    };
}

function TableMarker({
    table,
    canDrag,
    isDragging,
    onEdit,
    onDragCancel,
    onDragEnd,
    onDragMove,
    onDragStart,
}: {
    table: CafeTable;
    canDrag: boolean;
    isDragging: boolean;
    onEdit: (table: CafeTable) => void;
    onDragCancel: (
        table: CafeTable,
        event: ReactPointerEvent<HTMLButtonElement>,
    ) => void;
    onDragEnd: (
        table: CafeTable,
        event: ReactPointerEvent<HTMLButtonElement>,
    ) => void;
    onDragMove: (
        table: CafeTable,
        event: ReactPointerEvent<HTMLButtonElement>,
    ) => void;
    onDragStart: (
        table: CafeTable,
        event: ReactPointerEvent<HTMLButtonElement>,
    ) => void;
}) {
    const chairCount = Math.min(Math.max(table.seats, 1), 12);
    const markerStyle: CSSProperties = {
        left: `${table.x_position}%`,
        top: `${table.y_position}%`,
    };

    return (
        <button
            type="button"
            onClick={() => onEdit(table)}
            onPointerCancel={(event) => onDragCancel(table, event)}
            onPointerDown={(event) => onDragStart(table, event)}
            onPointerMove={(event) => onDragMove(table, event)}
            onPointerUp={(event) => onDragEnd(table, event)}
            style={markerStyle}
            className={cn(
                'absolute flex -translate-x-1/2 -translate-y-1/2 flex-col items-center gap-1 rounded-full p-1 text-center transition outline-none',
                isDragging && 'z-30 scale-[1.03]',
                canDrag
                    ? 'cursor-grab touch-none hover:z-20 hover:scale-[1.02] focus-visible:ring-2 focus-visible:ring-ring active:cursor-grabbing'
                    : 'cursor-pointer hover:z-20 hover:scale-[1.02] focus-visible:ring-2 focus-visible:ring-ring',
            )}
            aria-label={`Столик ${table.name}`}
        >
            <span
                className={cn(
                    'relative flex items-center justify-center',
                    table.shape === 'oval' ? 'h-28 w-44' : 'h-32 w-32',
                )}
            >
                {Array.from({ length: chairCount }).map((_, index) => (
                    <span
                        key={index}
                        style={chairStyle(index, chairCount, table.shape)}
                        className="absolute size-4 rounded-[5px] border border-border bg-background shadow-xs"
                    />
                ))}

                <span
                    className={cn(
                        'relative z-10 flex flex-col items-center justify-center border-2 shadow-sm',
                        table.shape === 'oval'
                            ? 'h-16 w-28 rounded-full'
                            : 'size-20 rounded-full',
                        statusSurfaceClass(table.status),
                    )}
                >
                    <span className="text-lg leading-none font-semibold">
                        {table.name}
                    </span>
                    <span className="mt-1 flex items-center gap-1 text-xs">
                        <Armchair className="size-3" />
                        {table.seats}
                    </span>

                    {canDrag && (
                        <span className="absolute -top-2 -right-2 flex size-6 items-center justify-center rounded-full border bg-background text-foreground shadow-sm">
                            <Pencil className="size-3.5" />
                        </span>
                    )}
                </span>
            </span>

            <Badge
                variant="outline"
                className={cn(
                    'bg-background/95',
                    statusBadgeClass(table.status),
                )}
            >
                {table.status_label}
            </Badge>
        </button>
    );
}

function ProductImage({ product }: { product: Product }) {
    if (product.image_url) {
        return (
            <img
                src={product.image_url}
                alt={product.name}
                className="size-12 rounded-md border object-cover"
                loading="lazy"
            />
        );
    }

    return (
        <div className="flex size-12 items-center justify-center rounded-md border bg-muted text-sm font-semibold text-muted-foreground">
            {product.name.trim().slice(0, 1).toUpperCase() || '?'}
        </div>
    );
}

function TableFormFields({
    data,
    errors,
    setData,
    showLayoutFields = true,
    statusOptions,
    shapeOptions,
    prefix,
}: {
    data: CafeTableFormData;
    errors: TableFormErrors;
    setData: SetTableData;
    showLayoutFields?: boolean;
    statusOptions: SelectOption<CafeTableStatus>[];
    shapeOptions: SelectOption<CafeTableShape>[];
    prefix: string;
}) {
    const updateField = <Key extends keyof CafeTableFormData>(
        key: Key,
        value: CafeTableFormData[Key],
    ) => {
        setData({
            ...data,
            [key]: value,
        });
    };

    return (
        <div className="grid gap-4">
            {showLayoutFields && (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor={`${prefix}_name`}>Название</Label>
                        <Input
                            id={`${prefix}_name`}
                            value={data.name}
                            onChange={(event) =>
                                updateField('name', event.target.value)
                            }
                            maxLength={80}
                            required
                        />
                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor={`${prefix}_zone`}>Зона</Label>
                        <Input
                            id={`${prefix}_zone`}
                            value={data.zone}
                            onChange={(event) =>
                                updateField('zone', event.target.value)
                            }
                            maxLength={80}
                            required
                        />
                        <InputError message={errors.zone} />
                    </div>
                </>
            )}

            <div
                className={cn(
                    'grid gap-3',
                    showLayoutFields && 'sm:grid-cols-3',
                )}
            >
                {showLayoutFields && (
                    <div className="grid gap-2">
                        <Label htmlFor={`${prefix}_seats`}>Мест</Label>
                        <Input
                            id={`${prefix}_seats`}
                            type="number"
                            min="1"
                            max="20"
                            step="1"
                            value={data.seats}
                            onChange={(event) =>
                                updateField('seats', event.target.value)
                            }
                            required
                        />
                        <InputError message={errors.seats} />
                    </div>
                )}

                <div className="grid gap-2">
                    <Label htmlFor={`${prefix}_status`}>Статус</Label>
                    <Select
                        value={data.status}
                        onValueChange={(value) =>
                            updateField('status', value as CafeTableStatus)
                        }
                    >
                        <SelectTrigger
                            id={`${prefix}_status`}
                            className="w-full"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {statusOptions.map((option) => (
                                <SelectItem
                                    key={option.value}
                                    value={option.value}
                                >
                                    {option.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.status} />
                </div>

                {showLayoutFields && (
                    <div className="grid gap-2">
                        <Label htmlFor={`${prefix}_shape`}>Форма</Label>
                        <Select
                            value={data.shape}
                            onValueChange={(value) =>
                                updateField('shape', value as CafeTableShape)
                            }
                        >
                            <SelectTrigger
                                id={`${prefix}_shape`}
                                className="w-full"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {shapeOptions.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={errors.shape} />
                    </div>
                )}
            </div>

            {showLayoutFields && (
                <div className="grid gap-3 sm:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor={`${prefix}_x_position`}>
                            Позиция X
                        </Label>
                        <Input
                            id={`${prefix}_x_position`}
                            type="number"
                            min="8"
                            max="92"
                            step="1"
                            value={data.x_position}
                            onChange={(event) =>
                                updateField('x_position', event.target.value)
                            }
                            required
                        />
                        <input
                            type="range"
                            min="8"
                            max="92"
                            step="1"
                            value={data.x_position}
                            onChange={(event) =>
                                updateField('x_position', event.target.value)
                            }
                            className="w-full accent-primary"
                            aria-label="Позиция X"
                        />
                        <InputError message={errors.x_position} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor={`${prefix}_y_position`}>
                            Позиция Y
                        </Label>
                        <Input
                            id={`${prefix}_y_position`}
                            type="number"
                            min="8"
                            max="92"
                            step="1"
                            value={data.y_position}
                            onChange={(event) =>
                                updateField('y_position', event.target.value)
                            }
                            required
                        />
                        <input
                            type="range"
                            min="8"
                            max="92"
                            step="1"
                            value={data.y_position}
                            onChange={(event) =>
                                updateField('y_position', event.target.value)
                            }
                            className="w-full accent-primary"
                            aria-label="Позиция Y"
                        />
                        <InputError message={errors.y_position} />
                    </div>
                </div>
            )}
        </div>
    );
}

export default function CafeFloorPlan({
    tables,
    metrics,
    zones,
    statusOptions,
    shapeOptions,
    currentShift,
    products,
    canManage,
}: Props) {
    const availableZones = zones.length > 0 ? zones : defaultZones;
    const planRef = useRef<HTMLDivElement | null>(null);
    const dragStateRef = useRef<DragState | null>(null);
    const tablePositionsRef = useRef<Record<number, TablePosition>>({});
    const suppressNextClickRef = useRef(false);
    const [createOpen, setCreateOpen] = useState(false);
    const [editTable, setEditTable] = useState<CafeTable | null>(null);
    const [editMode, setEditMode] = useState<EditMode>('status');
    const [orderTable, setOrderTable] = useState<CafeTable | null>(null);
    const [orderQuery, setOrderQuery] = useState('');
    const [orderCart, setOrderCart] = useState<CartLine[]>([]);
    const [orderMessage, setOrderMessage] = useState<string | null>(null);
    const [isMapEditing, setIsMapEditing] = useState(false);
    const [draggingTableId, setDraggingTableId] = useState<number | null>(null);
    const [tablePositions, setTablePositions] = useState<
        Record<number, TablePosition>
    >({});

    const createForm = useForm<CafeTableFormData>(
        nextTableData(tables, availableZones),
    );
    const editForm = useForm<CafeTableFormData>({
        name: '',
        zone: availableZones[0] ?? defaultZones[0],
        seats: '4',
        status: 'available',
        shape: 'round',
        x_position: '50',
        y_position: '50',
    });
    const orderForm = useForm<TableOrderFormData>({
        payment_method: 'cash',
        paid_amount: '',
        items: [],
    });

    const visibleTables = useMemo(
        () =>
            tables.map((table) => ({
                ...table,
                ...(tablePositions[table.id] ?? {}),
            })),
        [tablePositions, tables],
    );

    const zonesSummary = useMemo(
        () =>
            availableZones.map((zone) => {
                const zoneTables = tables.filter(
                    (table) => table.zone === zone,
                );

                return {
                    name: zone,
                    tables: zoneTables.length,
                    seats: zoneTables.reduce(
                        (total, table) => total + table.seats,
                        0,
                    ),
                };
            }),
        [availableZones, tables],
    );

    const filteredProducts = useMemo(() => {
        const needle = orderQuery.trim().toLowerCase();

        if (!needle) {
            return products;
        }

        return products.filter(
            (product) =>
                product.name.toLowerCase().includes(needle) ||
                product.barcode.includes(needle),
        );
    }, [orderQuery, products]);

    const orderSubtotal = useMemo(
        () =>
            orderCart.reduce(
                (total, line) =>
                    total + line.quantity * line.product.sale_price,
                0,
            ),
        [orderCart],
    );

    const orderItemsQuantity = useMemo(
        () => orderCart.reduce((total, line) => total + line.quantity, 0),
        [orderCart],
    );

    const orderPaidAmount = Number(orderForm.data.paid_amount || 0);
    const orderRemainingAmount =
        orderForm.data.payment_method === 'cash'
            ? Math.max(0, orderSubtotal - orderPaidAmount)
            : 0;
    const orderChangeAmount =
        orderForm.data.payment_method === 'cash'
            ? Math.max(0, orderPaidAmount - orderSubtotal)
            : 0;
    const canSubmitOrder =
        currentShift !== null &&
        orderCart.length > 0 &&
        !orderForm.processing &&
        (orderForm.data.payment_method === 'card' ||
            orderPaidAmount >= orderSubtotal);

    const updateTablePosition = (tableId: number, position: TablePosition) => {
        tablePositionsRef.current = {
            ...tablePositionsRef.current,
            [tableId]: position,
        };
        setTablePositions(tablePositionsRef.current);
    };

    const clearTablePosition = (tableId: number) => {
        const nextPositions = { ...tablePositionsRef.current };

        delete nextPositions[tableId];
        tablePositionsRef.current = nextPositions;
        setTablePositions(nextPositions);
    };

    const clampPosition = (position: TablePosition): TablePosition => ({
        x_position: Math.min(92, Math.max(8, position.x_position)),
        y_position: Math.min(92, Math.max(8, position.y_position)),
    });

    const positionFromPointer = (pointer: {
        clientX: number;
        clientY: number;
    }): TablePosition | null => {
        const plan = planRef.current;

        if (!plan) {
            return null;
        }

        const rect = plan.getBoundingClientRect();

        if (rect.width === 0 || rect.height === 0) {
            return null;
        }

        const x = Math.round(
            ((pointer.clientX - rect.left) / rect.width) * 100,
        );
        const y = Math.round(
            ((pointer.clientY - rect.top) / rect.height) * 100,
        );

        return {
            x_position: x,
            y_position: y,
        };
    };

    const positionFromDrag = (
        pointer: {
            clientX: number;
            clientY: number;
        },
        dragState: DragState,
    ): TablePosition | null => {
        const pointerPosition = positionFromPointer(pointer);

        if (!pointerPosition) {
            return null;
        }

        return clampPosition({
            x_position: pointerPosition.x_position + dragState.offsetX,
            y_position: pointerPosition.y_position + dragState.offsetY,
        });
    };

    const persistTablePosition = (
        table: CafeTable,
        position: TablePosition,
    ) => {
        router.patch(
            `/cafe/floor-plan/tables/${table.id}`,
            {
                name: table.name,
                zone: table.zone,
                seats: table.seats,
                status: table.status,
                shape: table.shape,
                map_editing: true,
                x_position: position.x_position,
                y_position: position.y_position,
            },
            {
                preserveScroll: true,
                preserveState: true,
                onError: () => clearTablePosition(table.id),
                onSuccess: () => clearTablePosition(table.id),
            },
        );
    };

    const startTableDrag = (
        table: CafeTable,
        event: ReactPointerEvent<HTMLButtonElement>,
    ) => {
        if (
            !isMapEditing ||
            !canManage ||
            (event.pointerType === 'mouse' && event.button !== 0)
        ) {
            return;
        }

        const pointerPosition = positionFromPointer(event);

        if (!pointerPosition) {
            return;
        }

        const currentPosition = tablePositionsRef.current[table.id] ?? {
            x_position: table.x_position,
            y_position: table.y_position,
        };

        event.currentTarget.setPointerCapture(event.pointerId);
        dragStateRef.current = {
            tableId: table.id,
            pointerId: event.pointerId,
            offsetX: currentPosition.x_position - pointerPosition.x_position,
            offsetY: currentPosition.y_position - pointerPosition.y_position,
            startClientX: event.clientX,
            startClientY: event.clientY,
            moved: false,
        };
        setDraggingTableId(table.id);
        updateTablePosition(table.id, currentPosition);
    };

    const moveTableDrag = (
        table: CafeTable,
        event: ReactPointerEvent<HTMLButtonElement>,
    ) => {
        const dragState = dragStateRef.current;

        if (
            !dragState ||
            dragState.tableId !== table.id ||
            dragState.pointerId !== event.pointerId
        ) {
            return;
        }

        const position = positionFromDrag(event, dragState);

        if (!position) {
            return;
        }

        const distance = Math.hypot(
            event.clientX - dragState.startClientX,
            event.clientY - dragState.startClientY,
        );

        if (distance < dragMoveThreshold && !dragState.moved) {
            return;
        }

        dragState.moved = true;
        event.preventDefault();
        updateTablePosition(table.id, position);
    };

    const finishTableDrag = (
        table: CafeTable,
        event: ReactPointerEvent<HTMLButtonElement>,
    ) => {
        const dragState = dragStateRef.current;

        if (
            !dragState ||
            dragState.tableId !== table.id ||
            dragState.pointerId !== event.pointerId
        ) {
            return;
        }

        const position = positionFromDrag(event, dragState) ??
            tablePositionsRef.current[table.id] ?? {
                x_position: table.x_position,
                y_position: table.y_position,
            };
        const distance = Math.hypot(
            event.clientX - dragState.startClientX,
            event.clientY - dragState.startClientY,
        );
        const moved = dragState.moved || distance >= dragMoveThreshold;

        if (event.currentTarget.hasPointerCapture(event.pointerId)) {
            event.currentTarget.releasePointerCapture(event.pointerId);
        }

        dragStateRef.current = null;
        setDraggingTableId(null);

        if (!moved) {
            return;
        }

        event.preventDefault();
        updateTablePosition(table.id, position);
        suppressNextClickRef.current = true;
        window.setTimeout(() => {
            suppressNextClickRef.current = false;
        }, 0);
        persistTablePosition(table, position);
    };

    const cancelTableDrag = (
        table: CafeTable,
        event: ReactPointerEvent<HTMLButtonElement>,
    ) => {
        const dragState = dragStateRef.current;

        if (
            !dragState ||
            dragState.tableId !== table.id ||
            dragState.pointerId !== event.pointerId
        ) {
            return;
        }

        if (event.currentTarget.hasPointerCapture(event.pointerId)) {
            event.currentTarget.releasePointerCapture(event.pointerId);
        }

        dragStateRef.current = null;
        setDraggingTableId(null);
        updateTablePosition(table.id, {
            x_position: table.x_position,
            y_position: table.y_position,
        });
    };

    const openCreate = () => {
        createForm.clearErrors();
        createForm.setData(nextTableData(tables, availableZones));
        setCreateOpen(true);
    };

    const fillEditForm = (table: CafeTable) => {
        if (!canManage) {
            return;
        }

        editForm.clearErrors();
        editForm.setData({
            name: table.name,
            zone: table.zone,
            seats: String(table.seats),
            status: table.status,
            shape: table.shape,
            x_position: String(table.x_position),
            y_position: String(table.y_position),
        });
        setEditTable(table);
    };

    const openTableOrder = (table: CafeTable) => {
        if (suppressNextClickRef.current) {
            suppressNextClickRef.current = false;

            return;
        }

        orderForm.clearErrors();
        orderForm.setData({
            payment_method: 'cash',
            paid_amount: '',
            items: [],
        });
        setOrderQuery('');
        setOrderCart([]);
        setOrderMessage(
            currentShift ? null : 'Откройте смену в кассе перед заказом.',
        );
        setOrderTable(table);
    };

    const openMapEdit = (table: CafeTable) => {
        if (suppressNextClickRef.current) {
            suppressNextClickRef.current = false;

            return;
        }

        setEditMode('map');
        fillEditForm(table);
    };

    const addOrderProduct = (product: Product, quantity = 1) => {
        setOrderMessage(null);

        if (!currentShift) {
            setOrderMessage('Откройте смену в кассе перед заказом.');

            return;
        }

        setOrderCart((currentCart) => {
            const existingLine = currentCart.find(
                (line) => line.product.id === product.id,
            );
            const currentQuantity = existingLine?.quantity ?? 0;

            if (currentQuantity + quantity > product.quantity) {
                setOrderMessage(`Недостаточно остатка: ${product.name}`);

                return currentCart;
            }

            if (existingLine) {
                return currentCart.map((line) =>
                    line.product.id === product.id
                        ? { ...line, quantity: line.quantity + quantity }
                        : line,
                );
            }

            return [...currentCart, { product, quantity }];
        });
    };

    const removeOrderProduct = (productId: number) => {
        setOrderCart((currentCart) =>
            currentCart.filter((line) => line.product.id !== productId),
        );
    };

    const setOrderProductQuantity = (product: Product, quantity: number) => {
        if (!Number.isFinite(quantity) || quantity <= 0) {
            removeOrderProduct(product.id);

            return;
        }

        setOrderCart((currentCart) =>
            currentCart.map((line) =>
                line.product.id === product.id
                    ? {
                          ...line,
                          quantity: Math.min(
                              Math.floor(quantity),
                              product.quantity,
                          ),
                      }
                    : line,
            ),
        );
    };

    const closeOrderDialog = () => {
        orderForm.clearErrors();
        setOrderTable(null);
        setOrderQuery('');
        setOrderCart([]);
        setOrderMessage(null);
    };

    const handleOrderSearchSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        const needle = orderQuery.trim();

        if (!needle) {
            return;
        }

        const exactBarcode = products.find(
            (product) => product.barcode === needle,
        );
        const product = exactBarcode ?? filteredProducts[0];

        if (!product) {
            setOrderMessage('Товар не найден.');

            return;
        }

        addOrderProduct(product);
        setOrderQuery('');
    };

    const handleOrderSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!orderTable) {
            return;
        }

        orderForm.transform((data) => ({
            ...data,
            paid_amount:
                data.payment_method === 'cash'
                    ? data.paid_amount
                    : orderSubtotal.toFixed(2),
            items: orderCart.map((line) => ({
                id: line.product.id,
                quantity: line.quantity,
            })),
        }));
        orderForm.post(`/cafe/floor-plan/tables/${orderTable.id}/orders`, {
            preserveScroll: true,
            onSuccess: () => closeOrderDialog(),
            onFinish: () => {
                orderForm.transform((data) => data);
            },
        });
    };

    const handleCreateSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        createForm.post('/cafe/floor-plan/tables', {
            preserveScroll: true,
            onSuccess: () => setCreateOpen(false),
        });
    };

    const handleEditSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!editTable) {
            return;
        }

        const isLayoutEdit = editMode === 'map';

        editForm.transform((data) =>
            isLayoutEdit
                ? { ...data, map_editing: true }
                : { status: data.status },
        );
        editForm.patch(`/cafe/floor-plan/tables/${editTable.id}`, {
            preserveScroll: true,
            onSuccess: () => setEditTable(null),
            onFinish: () => {
                editForm.transform((data) => data);
            },
        });
    };

    return (
        <BusinessModulePage
            title="Карта зала"
            description="Столы, зоны обслуживания, посадочные места и текущая загрузка."
            badge="Кафе"
            metrics={metrics}
        >
            <div className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_340px]">
                <Card className="border">
                    <CardHeader className="gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-center gap-2">
                            <Map className="size-4 text-muted-foreground" />
                            <CardTitle className="text-base">
                                План зала
                            </CardTitle>
                        </div>

                        {canManage && (
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    type="button"
                                    variant={
                                        isMapEditing ? 'default' : 'outline'
                                    }
                                    size="sm"
                                    disabled={draggingTableId !== null}
                                    onClick={() =>
                                        setIsMapEditing((editing) => !editing)
                                    }
                                >
                                    {isMapEditing ? (
                                        <Check className="size-4" />
                                    ) : (
                                        <Pencil className="size-4" />
                                    )}
                                    {isMapEditing
                                        ? 'Готово'
                                        : 'Редактировать карту'}
                                </Button>

                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={openCreate}
                                >
                                    <Plus className="size-4" />
                                    Новый столик
                                </Button>
                            </div>
                        )}
                    </CardHeader>
                    <CardContent>
                        <div
                            ref={planRef}
                            className={cn(
                                'relative min-h-[560px] overflow-hidden rounded-lg border bg-muted/20',
                                isMapEditing &&
                                    'border-primary/60 ring-2 ring-primary/15',
                            )}
                            style={{
                                backgroundImage:
                                    'linear-gradient(to right, rgba(148, 163, 184, 0.16) 1px, transparent 1px), linear-gradient(to bottom, rgba(148, 163, 184, 0.16) 1px, transparent 1px)',
                                backgroundSize: '32px 32px',
                            }}
                        >
                            <div className="absolute top-5 left-5 rounded-full border bg-background/85 px-3 py-1 text-xs font-medium text-muted-foreground">
                                Бар
                            </div>
                            <div className="absolute top-5 right-5 rounded-full border bg-background/85 px-3 py-1 text-xs font-medium text-muted-foreground">
                                VIP
                            </div>
                            <div className="absolute right-5 bottom-5 rounded-full border bg-background/85 px-3 py-1 text-xs font-medium text-muted-foreground">
                                Терраса
                            </div>
                            <div className="absolute inset-x-8 top-1/2 border-t border-dashed border-border" />
                            <div className="absolute inset-y-8 left-1/2 border-l border-dashed border-border" />

                            {visibleTables.map((table) => (
                                <TableMarker
                                    key={table.id}
                                    table={table}
                                    canDrag={canManage && isMapEditing}
                                    isDragging={draggingTableId === table.id}
                                    onDragCancel={cancelTableDrag}
                                    onDragEnd={finishTableDrag}
                                    onDragMove={moveTableDrag}
                                    onDragStart={startTableDrag}
                                    onEdit={
                                        isMapEditing
                                            ? openMapEdit
                                            : openTableOrder
                                    }
                                />
                            ))}

                            {tables.length === 0 && (
                                <div className="absolute inset-0 flex items-center justify-center p-6 text-center">
                                    <div className="grid gap-3">
                                        <div className="text-lg font-semibold">
                                            Столиков пока нет
                                        </div>
                                        {canManage && (
                                            <Button
                                                type="button"
                                                onClick={openCreate}
                                            >
                                                <Plus className="size-4" />
                                                Добавить столик
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            )}
                        </div>
                    </CardContent>
                </Card>

                <div className="grid content-start gap-4">
                    <Card className="border">
                        <CardHeader>
                            <CardTitle className="text-base">Зоны</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3 text-sm">
                            {zonesSummary.map((zone) => (
                                <div
                                    key={zone.name}
                                    className="flex items-center justify-between gap-3 rounded-lg border px-4 py-3"
                                >
                                    <div>
                                        <div className="font-medium">
                                            {zone.name}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {zone.seats} мест
                                        </div>
                                    </div>
                                    <Badge variant="secondary">
                                        {zone.tables}
                                    </Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>

                    {canManage && (
                        <Card className="border">
                            <CardHeader className="gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <CardTitle className="text-base">
                                    Управление
                                </CardTitle>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={openCreate}
                                >
                                    <Plus className="size-4" />
                                    Добавить
                                </Button>
                            </CardHeader>
                            <CardContent className="grid gap-2">
                                {tables.length === 0 && (
                                    <div className="py-4 text-sm text-muted-foreground">
                                        Список пуст
                                    </div>
                                )}

                                {tables.map((table) => (
                                    <button
                                        key={table.id}
                                        type="button"
                                        onClick={() =>
                                            isMapEditing
                                                ? openMapEdit(table)
                                                : openTableOrder(table)
                                        }
                                        className="flex w-full items-center justify-between gap-3 rounded-md px-2 py-2 text-left text-sm transition hover:bg-muted"
                                    >
                                        <span>
                                            <span className="font-medium">
                                                {table.name}
                                            </span>
                                            <span className="ml-2 text-muted-foreground">
                                                {table.zone}
                                            </span>
                                        </span>
                                        <Pencil className="size-4 text-muted-foreground" />
                                    </button>
                                ))}
                            </CardContent>
                        </Card>
                    )}
                </div>
            </div>

            <Dialog
                open={orderTable !== null}
                onOpenChange={(isOpen) => {
                    if (!isOpen) {
                        closeOrderDialog();
                    }
                }}
            >
                <DialogContent className="max-h-[92vh] overflow-hidden sm:max-w-5xl">
                    <DialogHeader>
                        <DialogTitle>
                            {orderTable
                                ? `Заказ: столик ${orderTable.name}`
                                : 'Заказ столика'}
                        </DialogTitle>
                    </DialogHeader>

                    {orderTable && (
                        <div className="grid min-h-0 gap-4 lg:grid-cols-[minmax(0,1fr)_380px]">
                            <div className="min-w-0 overflow-hidden rounded-lg border">
                                <div className="border-b p-3">
                                    <form onSubmit={handleOrderSearchSubmit}>
                                        <div className="flex gap-2">
                                            <div className="relative min-w-0 flex-1">
                                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                                <Input
                                                    value={orderQuery}
                                                    onChange={(event) =>
                                                        setOrderQuery(
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="pl-9"
                                                    placeholder="Штрихкод или название"
                                                />
                                            </div>
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                disabled={!currentShift}
                                            >
                                                <Plus className="size-4" />
                                                Добавить
                                            </Button>
                                        </div>
                                    </form>

                                    {orderMessage && (
                                        <div className="mt-2 text-sm text-destructive">
                                            {orderMessage}
                                        </div>
                                    )}
                                </div>

                                <div className="grid max-h-[54vh] gap-3 overflow-y-auto p-3 sm:grid-cols-2 xl:grid-cols-3">
                                    {filteredProducts.length === 0 && (
                                        <div className="col-span-full rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                                            Товары не найдены
                                        </div>
                                    )}

                                    {filteredProducts.map((product) => (
                                        <button
                                            key={product.id}
                                            type="button"
                                            onClick={() =>
                                                addOrderProduct(product)
                                            }
                                            disabled={!currentShift}
                                            className="flex min-h-28 gap-3 rounded-lg border bg-background p-3 text-left transition hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            <ProductImage product={product} />
                                            <div className="min-w-0 flex-1">
                                                <div className="line-clamp-2 font-medium">
                                                    {product.name}
                                                </div>
                                                <div className="mt-1 font-mono text-xs text-muted-foreground">
                                                    {product.barcode}
                                                </div>
                                                <div className="mt-3 flex items-center justify-between gap-2">
                                                    <Badge variant="secondary">
                                                        {product.quantity} шт.
                                                    </Badge>
                                                    <div className="font-semibold">
                                                        {formatAmount(
                                                            product.sale_price,
                                                        )}
                                                    </div>
                                                </div>
                                            </div>
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <form
                                className="flex min-h-0 flex-col rounded-lg border"
                                onSubmit={handleOrderSubmit}
                            >
                                <div className="flex items-center justify-between border-b p-3">
                                    <div className="flex items-center gap-2">
                                        <ShoppingCart className="size-4 text-muted-foreground" />
                                        <div>
                                            <div className="font-semibold">
                                                Чек
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {orderItemsQuantity} позиций
                                            </div>
                                        </div>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => setOrderCart([])}
                                        disabled={orderCart.length === 0}
                                    >
                                        <Trash2 className="size-4" />
                                        Очистить
                                    </Button>
                                </div>

                                <div className="min-h-0 flex-1 overflow-y-auto p-3">
                                    {orderCart.length === 0 && (
                                        <div className="flex min-h-44 items-center justify-center rounded-lg border border-dashed text-center text-sm text-muted-foreground">
                                            Чек пуст
                                        </div>
                                    )}

                                    <div className="space-y-3">
                                        {orderCart.map((line) => (
                                            <div
                                                key={line.product.id}
                                                className="rounded-lg border p-3"
                                            >
                                                <div className="flex gap-3">
                                                    <ProductImage
                                                        product={line.product}
                                                    />
                                                    <div className="min-w-0 flex-1">
                                                        <div className="truncate font-medium">
                                                            {line.product.name}
                                                        </div>
                                                        <div className="font-mono text-xs text-muted-foreground">
                                                            {
                                                                line.product
                                                                    .barcode
                                                            }
                                                        </div>
                                                        <div className="mt-2 font-semibold">
                                                            {formatAmount(
                                                                line.product
                                                                    .sale_price,
                                                            )}
                                                        </div>
                                                    </div>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        onClick={() =>
                                                            removeOrderProduct(
                                                                line.product.id,
                                                            )
                                                        }
                                                        aria-label="Удалить из чека"
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                </div>

                                                <div className="mt-3 flex items-center justify-between gap-3">
                                                    <div className="flex items-center gap-2">
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="icon"
                                                            onClick={() =>
                                                                setOrderProductQuantity(
                                                                    line.product,
                                                                    line.quantity -
                                                                        1,
                                                                )
                                                            }
                                                            aria-label="Уменьшить количество"
                                                        >
                                                            <Minus className="size-4" />
                                                        </Button>
                                                        <Input
                                                            value={
                                                                line.quantity
                                                            }
                                                            type="number"
                                                            min="1"
                                                            max={
                                                                line.product
                                                                    .quantity
                                                            }
                                                            step="1"
                                                            onChange={(event) =>
                                                                setOrderProductQuantity(
                                                                    line.product,
                                                                    Number(
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    ),
                                                                )
                                                            }
                                                            className="w-20 text-center"
                                                        />
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="icon"
                                                            onClick={() =>
                                                                addOrderProduct(
                                                                    line.product,
                                                                )
                                                            }
                                                            disabled={
                                                                line.quantity >=
                                                                line.product
                                                                    .quantity
                                                            }
                                                            aria-label="Увеличить количество"
                                                        >
                                                            <Plus className="size-4" />
                                                        </Button>
                                                    </div>

                                                    <div className="text-right font-semibold">
                                                        {formatAmount(
                                                            line.quantity *
                                                                line.product
                                                                    .sale_price,
                                                        )}
                                                    </div>
                                                </div>
                                            </div>
                                        ))}
                                    </div>

                                    <InputError
                                        className="mt-3"
                                        message={orderForm.errors.items}
                                    />
                                    <InputError
                                        className="mt-2"
                                        message={
                                            (
                                                orderForm.errors as Partial<
                                                    Record<string, string>
                                                >
                                            ).shift
                                        }
                                    />
                                </div>

                                <div className="space-y-4 border-t p-3">
                                    <div className="grid grid-cols-2 gap-2">
                                        <Button
                                            type="button"
                                            variant={
                                                orderForm.data
                                                    .payment_method === 'cash'
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            onClick={() =>
                                                orderForm.setData(
                                                    'payment_method',
                                                    'cash',
                                                )
                                            }
                                        >
                                            <Banknote className="size-4" />
                                            Наличные
                                        </Button>
                                        <Button
                                            type="button"
                                            variant={
                                                orderForm.data
                                                    .payment_method === 'card'
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            onClick={() =>
                                                orderForm.setData(
                                                    'payment_method',
                                                    'card',
                                                )
                                            }
                                        >
                                            <CreditCard className="size-4" />
                                            Карта
                                        </Button>
                                    </div>

                                    {orderForm.data.payment_method ===
                                        'cash' && (
                                        <div className="grid gap-2">
                                            <Label htmlFor="table_paid_amount">
                                                Получено
                                            </Label>
                                            <Input
                                                id="table_paid_amount"
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={
                                                    orderForm.data.paid_amount
                                                }
                                                onChange={(event) =>
                                                    orderForm.setData(
                                                        'paid_amount',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                            <InputError
                                                message={
                                                    orderForm.errors.paid_amount
                                                }
                                            />
                                        </div>
                                    )}

                                    <div className="space-y-2 rounded-lg border bg-muted/30 p-3">
                                        <div className="flex justify-between text-sm">
                                            <span className="text-muted-foreground">
                                                Оплата
                                            </span>
                                            <span>
                                                {paymentLabel(
                                                    orderForm.data
                                                        .payment_method,
                                                )}
                                            </span>
                                        </div>
                                        <div className="flex justify-between text-sm">
                                            <span className="text-muted-foreground">
                                                Итого
                                            </span>
                                            <span className="font-semibold">
                                                {formatAmount(orderSubtotal)}
                                            </span>
                                        </div>
                                        {orderForm.data.payment_method ===
                                            'cash' && (
                                            <>
                                                <div className="flex justify-between text-sm">
                                                    <span className="text-muted-foreground">
                                                        Осталось
                                                    </span>
                                                    <span>
                                                        {formatAmount(
                                                            orderRemainingAmount,
                                                        )}
                                                    </span>
                                                </div>
                                                <div className="flex justify-between text-sm">
                                                    <span className="text-muted-foreground">
                                                        Сдача
                                                    </span>
                                                    <span className="font-semibold">
                                                        {formatAmount(
                                                            orderChangeAmount,
                                                        )}
                                                    </span>
                                                </div>
                                            </>
                                        )}
                                    </div>

                                    <DialogFooter>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={closeOrderDialog}
                                        >
                                            Отмена
                                        </Button>
                                        <Button
                                            type="submit"
                                            disabled={!canSubmitOrder}
                                        >
                                            <ShoppingCart className="size-4" />
                                            Пробить заказ
                                        </Button>
                                    </DialogFooter>
                                </div>
                            </form>
                        </div>
                    )}
                </DialogContent>
            </Dialog>

            <Dialog
                open={createOpen}
                onOpenChange={(isOpen) => {
                    setCreateOpen(isOpen);

                    if (!isOpen) {
                        createForm.clearErrors();
                    }
                }}
            >
                <DialogContent className="sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>Новый столик</DialogTitle>
                    </DialogHeader>

                    <form className="space-y-4" onSubmit={handleCreateSubmit}>
                        <TableFormFields
                            data={createForm.data}
                            errors={createForm.errors}
                            setData={(nextData) => createForm.setData(nextData)}
                            statusOptions={statusOptions}
                            shapeOptions={shapeOptions}
                            prefix="create_table"
                        />

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setCreateOpen(false)}
                            >
                                Отмена
                            </Button>
                            <Button
                                type="submit"
                                disabled={createForm.processing}
                            >
                                <Plus className="size-4" />
                                Добавить
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={editTable !== null}
                onOpenChange={(isOpen) => {
                    if (!isOpen) {
                        editForm.clearErrors();
                        setEditMode('status');
                        setEditTable(null);
                    }
                }}
            >
                <DialogContent
                    className={cn(
                        'sm:max-w-md',
                        editMode === 'map' && 'sm:max-w-xl',
                    )}
                >
                    <DialogHeader>
                        <DialogTitle>
                            {editTable
                                ? `Столик ${editTable.name}`
                                : 'Редактировать столик'}
                        </DialogTitle>
                    </DialogHeader>

                    {editTable && (
                        <form className="space-y-4" onSubmit={handleEditSubmit}>
                            <TableFormFields
                                data={editForm.data}
                                errors={editForm.errors}
                                setData={(nextData) =>
                                    editForm.setData(nextData)
                                }
                                statusOptions={statusOptions}
                                shapeOptions={shapeOptions}
                                prefix="edit_table"
                                showLayoutFields={editMode === 'map'}
                            />

                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        setEditMode('status');
                                        setEditTable(null);
                                    }}
                                >
                                    Отмена
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={editForm.processing}
                                >
                                    <Pencil className="size-4" />
                                    Сохранить
                                </Button>
                            </DialogFooter>
                        </form>
                    )}
                </DialogContent>
            </Dialog>
        </BusinessModulePage>
    );
}

CafeFloorPlan.layout = {
    breadcrumbs: [
        { title: 'Кафе', href: '/cafe/floor-plan' },
        { title: 'Карта зала', href: '/cafe/floor-plan' },
    ],
};
