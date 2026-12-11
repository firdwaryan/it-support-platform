<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Company;
use App\Models\Department;
use App\Models\Location;
use Illuminate\Http\JsonResponse;

class ItamMasterDataController extends Controller
{
    /**
     * Single Source of Truth endpoint for ITAM utilities (Generator QR & BAST).
     * Always returns live master data directly from MySQL tables.
     */
    public function index(): JsonResponse
    {
        $companyName = Company::orderBy('id')->value('name') ?: 'PT. Bali Maya Permai';

        $categories = Category::query()
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->whereIn('category_type', ['asset', 'accessory', 'consumable', 'component'])
            ->orderByRaw("CASE category_type WHEN 'asset' THEN 1 WHEN 'accessory' THEN 2 WHEN 'component' THEN 3 WHEN 'consumable' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get(['id', 'name', 'category_type'])
            ->map(function (Category $cat) {
                $code = $this->deriveCategoryCode($cat->name, $cat->category_type);
                return [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'code' => $code,
                    'type' => $cat->category_type,
                ];
            })
            ->values();

        $departments = Department::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(function (Department $dept) {
                $code = $this->deriveDepartmentCode($dept->name);
                $short = $this->deriveDepartmentBadge($dept->name, $code);
                return [
                    'id' => $dept->id,
                    'name' => $dept->name,
                    'code' => $code,
                    'short' => $short,
                ];
            })
            ->values();

        $locations = Location::query()
            ->orderBy('id')
            ->get(['id', 'name', 'parent_id'])
            ->map(function (Location $loc) {
                return [
                    'id' => $loc->id,
                    'name' => $loc->name,
                    'code' => $this->deriveLocationCode($loc->name),
                    'group' => $this->deriveLocationGroup($loc->name),
                    'parent_id' => $loc->parent_id,
                ];
            })
            ->values();

        return response()->json([
            'company_name' => $companyName,
            'categories' => $categories,
            'departments' => $departments,
            'locations' => $locations,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    private function extractParenCode(string $name): ?string
    {
        if (preg_match('/\(([A-Za-z0-9]{2,6})\)\s*$/', trim($name), $m)) {
            return strtoupper($m[1]);
        }
        return null;
    }

    private function makeGenericCode(string $name, int $maxLen = 3): string
    {
        $clean = preg_replace('/\([^)]*\)/', '', $name);
        $clean = preg_replace('/[^A-Za-z0-9\s]/', ' ', $clean);
        $words = array_values(array_filter(explode(' ', trim($clean))));

        if (count($words) >= 2) {
            $initials = '';
            foreach ($words as $w) {
                $initials .= strtoupper($w[0]);
                if (strlen($initials) >= $maxLen) {
                    break;
                }
            }
            return $initials;
        }

        $word = strtoupper($words[0] ?? 'AST');
        return substr($word, 0, $maxLen);
    }

    private function deriveCategoryCode(string $name, string $type): string
    {
        if ($paren = $this->extractParenCode($name)) {
            return $paren;
        }

        $normalized = strtolower(trim($name));
        $map = [
            'pc desktop' => 'PC',
            'pc' => 'PC',
            'laptop' => 'LPT',
            'mini pc' => 'MPC',
            'monitor' => 'MON',
            'printer' => 'PRN',
            'scanner' => 'SCN',
            'ip phone' => 'IPP',
            'cctv' => 'CTV',
            'server' => 'SRV',
            'nas / storage' => 'NAS',
            'nas' => 'NAS',
            'router' => 'RTR',
            'switch' => 'SWT',
            'access point' => 'AP',
            'modem' => 'MDM',
            'ups' => 'UPS',
            'peripheral' => 'PRH',
            'aksesoris' => 'ACC',
            'consumable' => 'CSM',
        ];

        if (isset($map[$normalized])) {
            return $map[$normalized];
        }

        if ($type === 'consumable') {
            return 'CSM';
        }

        return $this->makeGenericCode($name, 3);
    }

    private function deriveDepartmentCode(string $name): string
    {
        if ($paren = $this->extractParenCode($name)) {
            return $paren;
        }

        $normalized = strtolower(trim($name));
        $map = [
            'accounting' => 'ACC',
            'analyst' => 'ANL',
            'collector' => 'COL',
            'cost control' => 'CC',
            'direktur' => 'DIR',
            'export & import' => 'EXIM',
            'finance' => 'FIN',
            'food service' => 'FS',
            'general affairs' => 'GA',
            'gudang / warehouse' => 'GDG',
            'gudang' => 'GDG',
            'human resources' => 'HR',
            'information technology' => 'IT',
            'marketing' => 'MKT',
            'new product development' => 'NPD',
            'purchasing' => 'PUR',
            'sales' => 'SLS',
            'sekretaris' => 'SEK',
            'tax' => 'TAX',
        ];

        return $map[$normalized] ?? $this->makeGenericCode($name, 3);
    }

    private function deriveDepartmentBadge(string $name, string $code): string
    {
        if ($paren = $this->extractParenCode($name)) {
            return $paren;
        }
        $clean = strtoupper(trim(preg_replace('/\s*\/.*$/', '', $name)));
        return strlen($clean) <= 13 ? $clean : $code;
    }

    private function deriveLocationCode(string $name): string
    {
        if ($paren = $this->extractParenCode($name)) {
            return $paren;
        }

        $trimmed = trim($name);

        if (preg_match('/^gudang\s+lantai\s*(\d+)$/i', $trimmed, $m)) {
            return 'GDG'.$m[1];
        }
        if (preg_match('/^lantai\s*(\d+)$/i', $trimmed, $m)) {
            return 'L'.$m[1];
        }

        $normalized = strtolower($trimmed);
        $map = [
            'warehouse' => 'WH',
            'gudang it' => 'GIT',
            'gudang' => 'GDG',
            'ruang server' => 'SRV',
            'server room' => 'SRV',
            'pos / area luar' => 'POS',
            'area luar' => 'POS',
        ];

        return $map[$normalized] ?? $this->makeGenericCode($trimmed, 3);
    }

    private function deriveLocationGroup(string $name): string
    {
        $lower = strtolower(trim($name));
        if (preg_match('/^lantai\s*\d+/i', $lower)) {
            return 'Lantai Kantor';
        }
        if (str_contains($lower, 'gudang') || str_contains($lower, 'warehouse')) {
            return 'Gudang & Warehouse';
        }
        return 'Area & Ruangan Lainnya';
    }
}
