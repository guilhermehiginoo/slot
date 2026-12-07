import { router } from '@inertiajs/react';
import RoomController from '@/actions/App/Http/Controllers/Admin/RoomController';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { roomTypeLabels } from '@/lib/rooms';

const allBuildings = 'all';
const allTypes = 'all';

type Filters = {
    building: string | null;
    type: string | null;
};

type Props = {
    filters: Filters;
    buildings: string[];
};

export function RoomFilters({ filters, buildings }: Props) {
    const apply = (changed: Partial<Filters>) => {
        const next = { ...filters, ...changed };
        const query: { building?: string; type?: string } = {};

        if (next.building) {
            query.building = next.building;
        }

        if (next.type) {
            query.type = next.type;
        }

        router.get(
            RoomController.index.url({ query }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <div className="grid gap-3 md:flex md:gap-4">
            <div className="grid gap-1.5 md:w-64">
                <Label htmlFor="building-filter">Prédio</Label>
                <Select
                    value={filters.building ?? allBuildings}
                    onValueChange={(value) =>
                        apply({
                            building: value === allBuildings ? null : value,
                        })
                    }
                >
                    <SelectTrigger
                        id="building-filter"
                        className="min-h-11 w-full bg-card"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={allBuildings}>
                            Todos os prédios
                        </SelectItem>
                        {buildings.map((building) => (
                            <SelectItem key={building} value={building}>
                                {building}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            <div className="grid gap-1.5 md:w-56">
                <Label htmlFor="type-filter">Tipo</Label>
                <Select
                    value={filters.type ?? allTypes}
                    onValueChange={(value) =>
                        apply({ type: value === allTypes ? null : value })
                    }
                >
                    <SelectTrigger
                        id="type-filter"
                        className="min-h-11 w-full bg-card"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={allTypes}>Todos os tipos</SelectItem>
                        {Object.entries(roomTypeLabels).map(
                            ([value, label]) => (
                                <SelectItem key={value} value={value}>
                                    {label}
                                </SelectItem>
                            ),
                        )}
                    </SelectContent>
                </Select>
            </div>
        </div>
    );
}
