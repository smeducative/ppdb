import { ExportStatusDialog } from "@/components/export-status-dialog";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Label } from "@/components/ui/label";
import {
	Select,
	SelectContent,
	SelectItem,
	SelectTrigger,
	SelectValue,
} from "@/components/ui/select";
import { cn } from "@/lib/utils";
import { Head, router } from "@inertiajs/react";
import {
	Cake,
	Film,
	Laptop,
	Leaf,
	Settings,
	UserCheck,
	Users,
	UserX,
	Wifi,
} from "lucide-react";
import {
	Bar,
	BarChart,
	CartesianGrid,
	Cell,
	Legend,
	Pie,
	PieChart,
	ResponsiveContainer,
	Tooltip,
	XAxis,
	YAxis,
} from "recharts";

interface PeriodeItem {
	id: number;
	nama: string;
	tanggal_mulai: string;
	tanggal_selesai: string;
	is_active: boolean;
}

interface DashboardProps {
	count: Record<string, number>;
	du: Record<string, number>;
	penerimaan: { diterima: number; ditolak: number };
	compareSx: { l: number[]; p: number[] };
	compareDx: { l: number[]; p: number[] };
	yearDiff: Record<string, { bulan: string; jumlah_pendaftar: number }[]>;
	yearDiffDaftarUlang: Record<
		string,
		{ bulan: string; jumlah_daftar_ulang: number }[]
	>;
	pendaftarPerSekolah: { asal_sekolah: string; as_count: number }[];
	pendaftarPerSekolahCount: { asal_sekolah: string; as_count: number }[];
	daftarUlangPerSekolah: { asal_sekolah: string; as_count: number }[];
	daftarUlangPerSekolahCount: { asal_sekolah: string; as_count: number }[];
	pendaftarPerDaerah: {
		kecamatan: string;
		kabupaten_kota: string;
		as_count: number;
	}[];
	umurStats: {
		rata_rata: number;
		minimum: number;
		maksimum: number;
	};
	umurDistribusi: { umur: number; jumlah: number }[];
	genderOverTime:
		| { bulan: string; laki: number; perempuan: number }[]
		| Record<string | number, { bulan: string; laki: number; perempuan: number }>;
	totalPendaftar: number;
	tahun: string;
	lastYear: string;
	years?: string[];
	periodes?: PeriodeItem[];
	monthsOrder?: string[];
}

const COLORS = [
	"#f56954",
	"#00c0ef",
	"#00a65a",
	"#f39c12",
	"#3c8dbc",
	"#6f42c1",
];
const JURUSAN_LABELS = ["TKJ", "AT", "BCF", "TSM", "TKR", "ACP"];
const DEFAULT_MONTHS = [
	"Jan",
	"Feb",
	"Mar",
	"Apr",
	"Mei",
	"Jun",
	"Jul",
	"Agu",
	"Sep",
	"Okt",
	"Nov",
	"Des",
];

function formatPeriodDate(dateString: string): string {
	if (!dateString) return "-";
	const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(dateString);
	if (!match) return dateString;
	const date = new Date(
		Number(match[1]),
		Number(match[2]) - 1,
		Number(match[3]),
	);
	return date.toLocaleDateString("id-ID", {
		day: "2-digit",
		month: "short",
		year: "numeric",
	});
}

export default function Dashboard({
	count,
	du,
	penerimaan,
	compareSx,
	compareDx,
	yearDiff,
	yearDiffDaftarUlang,
	pendaftarPerSekolah,
	pendaftarPerSekolahCount,
	daftarUlangPerSekolah,
	daftarUlangPerSekolahCount,
	pendaftarPerDaerah,
	umurStats,
	umurDistribusi,
	genderOverTime,
	totalPendaftar,
	tahun,
	lastYear,
	years,
	periodes,
	monthsOrder,
}: DashboardProps) {
	const yearOptions = years && years.length > 0 ? years : [tahun];
	const selectedPeriode = periodes?.find((p) => p.nama === String(tahun));

	// Handle year change
	const handleYearChange = (value: string) => {
		router.visit(route("dashboard", { tahun: value }), {
			preserveState: true,
			preserveScroll: true,
		});
	};

	// Helper to format data for charts
	const pieData = [
		{ name: "TKJ", value: count.tkj },
		{ name: "AT", value: count.atph },
		{ name: "BCF", value: count.bdp },
		{ name: "TSM", value: count.tsm },
		{ name: "TKR", value: count.tkr },
		{ name: "ACP", value: count.acp },
	];

	const pieDuData = [
		{ name: "TKJ", value: du.tkj },
		{ name: "AT", value: du.atph },
		{ name: "BCF", value: du.bdp },
		{ name: "TSM", value: du.tsm },
		{ name: "TKR", value: du.tkr },
		{ name: "ACP", value: du.acp },
	];

	const genderData = JURUSAN_LABELS.map((label, index) => ({
		name: label,
		Laki: compareSx.l[index],
		Perempuan: compareSx.p[index],
	}));

	const genderDuData = JURUSAN_LABELS.map((label, index) => ({
		name: label,
		Laki: compareDx.l[index],
		Perempuan: compareDx.p[index],
	}));

	// Transform yearDiff for Recharts
	const months =
		monthsOrder && monthsOrder.length > 0 ? monthsOrder : DEFAULT_MONTHS;

	const yearDiffData = months.map((month) => {
		const currentYearData = yearDiff?.[tahun]?.find((d) => d.bulan === month);
		const lastYearData = lastYear
			? yearDiff?.[lastYear]?.find((d) => d.bulan === month)
			: undefined;

		const row: Record<string, string | number> = {
			name: month,
			[tahun]: currentYearData?.jumlah_pendaftar || 0,
		};
		if (lastYear) {
			row[lastYear] = lastYearData?.jumlah_pendaftar || 0;
		}
		return row;
	});

	const yearDiffDuData = months.map((month) => {
		const currentYearData = yearDiffDaftarUlang?.[tahun]?.find(
			(d) => d.bulan === month,
		);
		const lastYearData = lastYear
			? yearDiffDaftarUlang?.[lastYear]?.find((d) => d.bulan === month)
			: undefined;

		const row: Record<string, string | number> = {
			name: month,
			[tahun]: currentYearData?.jumlah_daftar_ulang || 0,
		};
		if (lastYear) {
			row[lastYear] = lastYearData?.jumlah_daftar_ulang || 0;
		}
		return row;
	});

	// Transform genderOverTime for Recharts (stacked bar)
	const genderOverTimeList = Array.isArray(genderOverTime)
		? genderOverTime
		: Object.values(genderOverTime || {});
	const genderOverTimeData = genderOverTimeList.map((item) => ({
		name: item.bulan,
		Laki: item.laki,
		Perempuan: item.perempuan,
	}));

	// Transform top schools data for bar chart
	const topSchoolsData = (pendaftarPerSekolah || []).map((item) => ({
		name: item.asal_sekolah,
		jumlah: item.as_count,
	}));

	const topSchoolsDuData = (daftarUlangPerSekolah || []).map((item) => ({
		name: item.asal_sekolah,
		jumlah: item.as_count,
	}));

	const topSchoolsPendaftarCount = (pendaftarPerSekolahCount || []).slice(
		0,
		10,
	);
	const topSchoolsDaftarUlangCount = (daftarUlangPerSekolahCount || []).slice(
		0,
		10,
	);

	const topDaerahChart = (pendaftarPerDaerah || [])
		.slice(0, 10)
		.map((item) => ({
			name: `${item.kecamatan}, ${item.kabupaten_kota}`,
			jumlah: item.as_count,
		}));

	const totalPendaftarDaerah = (pendaftarPerDaerah || []).reduce(
		(sum, item) => sum + item.as_count,
		0,
	);

	const topDaerahTable = pendaftarPerDaerah || [];

	const umurChartData = (umurDistribusi || []).map((item) => ({
		name: `${item.umur} th`,
		jumlah: item.jumlah,
	}));

	const formatPercent = (value: number, total: number): string => {
		if (!total) {
			return "0%";
		}

		return `${((value / total) * 100).toFixed(1)}%`;
	};

	return (
		<>
			<Head title="Dashboard" />

			<div className="space-y-6">
				{/* Header with Year Filter */}
				<div className="flex flex-wrap justify-between items-center gap-4">
					<div>
						<h1 className="font-bold text-2xl">Dashboard</h1>
						{selectedPeriode && (
							<div className="flex flex-wrap items-center gap-2 mt-1 text-sm text-muted-foreground">
								<span>
									Periode {selectedPeriode.nama}:{" "}
									{formatPeriodDate(selectedPeriode.tanggal_mulai)} -{" "}
									{formatPeriodDate(selectedPeriode.tanggal_selesai)}
								</span>
								{selectedPeriode.is_active && <Badge>Aktif</Badge>}
							</div>
						)}
					</div>
					<div className="flex items-center gap-2">
						<Label htmlFor="year-filter">Periode / Tahun Ajaran:</Label>
						<Select value={String(tahun)} onValueChange={handleYearChange}>
							<SelectTrigger className="w-[150px]" id="year-filter">
								<SelectValue placeholder="Pilih Periode" />
							</SelectTrigger>
							<SelectContent>
								{yearOptions.map((year) => (
									<SelectItem key={year} value={String(year)}>
										{year}
									</SelectItem>
								))}
							</SelectContent>
						</Select>
					</div>
				</div>

				{/* Ringkasan Utama */}
				<section>
					<h3 className="mb-4 font-semibold text-xl">Ringkasan Utama</h3>
					<div className="gap-4 grid md:grid-cols-2 lg:grid-cols-4">
						<StatsCard
							title="Total Pendaftar"
							value={count.all}
							icon={Users}
							iconClassName="bg-amber-500"
						/>
						<StatsCard
							title="Total Daftar Ulang"
							value={du.all}
							icon={UserCheck}
							iconClassName="bg-sky-500"
						/>
						<StatsCard
							title="Total Peserta Diterima"
							value={penerimaan.diterima}
							icon={UserCheck}
							iconClassName="bg-emerald-500"
						/>
						<StatsCard
							title="Total Peserta Ditolak"
							value={penerimaan.ditolak}
							icon={UserX}
							iconClassName="bg-red-500"
						/>
					</div>
				</section>

				{/* Statistik per Jurusan */}
				<section>
					<h3 className="mb-4 font-semibold text-xl">
						Statistik per Jurusan - Pendaftar
					</h3>
					<div className="gap-4 grid md:grid-cols-2 lg:grid-cols-6 mb-6">
						<StatsCard
							title="AT"
							value={count.atph}
							icon={Leaf}
							iconClassName="bg-green-500"
						/>
						<StatsCard
							title="TSM"
							value={count.tsm}
							icon={Settings}
							iconClassName="bg-blue-500"
						/>
						<StatsCard
							title="TKR"
							value={count.tkr}
							icon={Settings}
							iconClassName="bg-cyan-500"
						/>
						<StatsCard
							title="TKJ"
							value={count.tkj}
							icon={Wifi}
							iconClassName="bg-rose-500"
						/>
						<StatsCard
							title="BCF"
							value={count.bdp}
							icon={Film}
							iconClassName="bg-orange-500"
						/>
						<StatsCard
							title="ACP"
							value={count.acp}
							icon={Laptop}
							iconClassName="bg-purple-500"
						/>
					</div>

					<h3 className="mb-4 font-semibold text-xl">
						Statistik per Jurusan - Daftar Ulang
					</h3>
					<div className="gap-4 grid md:grid-cols-2 lg:grid-cols-6">
						<StatsCard
							title="AT"
							value={du.atph}
							icon={Leaf}
							iconClassName="bg-green-500"
						/>
						<StatsCard
							title="TSM"
							value={du.tsm}
							icon={Settings}
							iconClassName="bg-blue-500"
						/>
						<StatsCard
							title="TKR"
							value={du.tkr}
							icon={Settings}
							iconClassName="bg-cyan-500"
						/>
						<StatsCard
							title="TKJ"
							value={du.tkj}
							icon={Wifi}
							iconClassName="bg-rose-500"
						/>
						<StatsCard
							title="BCF"
							value={du.bdp}
							icon={Film}
							iconClassName="bg-orange-500"
						/>
						<StatsCard
							title="ACP"
							value={du.acp}
							icon={Laptop}
							iconClassName="bg-purple-500"
						/>
					</div>
				</section>

				{/* Analisis per Jurusan - Grafik */}
				<section>
					<h3 className="mb-4 font-medium text-lg">
						Analisis per Jurusan - Grafik
					</h3>
					<div className="gap-4 grid md:grid-cols-2">
						{/* Gender comparison - Pendaftar */}
						<Card>
							<CardHeader>
								<CardTitle>Perbandingan Jenis Kelamin Pendaftar</CardTitle>
							</CardHeader>
							<CardContent className="px-1">
								<ResponsiveContainer width="100%" height={300}>
									<BarChart data={genderData}>
										<CartesianGrid strokeDasharray="3 3" />
										<XAxis dataKey="name" />
										<YAxis />
										<Tooltip />
										<Legend />
										<Bar dataKey="Perempuan" fill="#d2d6de" />
										<Bar dataKey="Laki" fill="#3b8bba" />
									</BarChart>
								</ResponsiveContainer>
							</CardContent>
						</Card>

						{/* Gender comparison - Daftar Ulang */}
						<Card>
							<CardHeader>
								<CardTitle>Perbandingan Jenis Kelamin Daftar Ulang</CardTitle>
							</CardHeader>
							<CardContent className="px-1">
								<ResponsiveContainer width="100%" height={300}>
									<BarChart data={genderDuData}>
										<CartesianGrid strokeDasharray="3 3" />
										<XAxis dataKey="name" />
										<YAxis />
										<Tooltip />
										<Legend />
										<Bar dataKey="Perempuan" fill="#d2d6de" />
										<Bar dataKey="Laki" fill="#3b8bba" />
									</BarChart>
								</ResponsiveContainer>
							</CardContent>
						</Card>

						{/* Pie Chart - Pendaftar per Jurusan */}
						<Card>
							<CardHeader>
								<CardTitle>Perbandingan Pendaftar Tiap Jurusan</CardTitle>
							</CardHeader>
							<CardContent className="px-1">
								<ResponsiveContainer width="100%" height={300}>
									<PieChart>
										<Pie
											data={pieData}
											cx="50%"
											cy="50%"
											labelLine={false}
											label={({ name, percent }) =>
												`${name} ${(percent * 100).toFixed(0)}%`
											}
											outerRadius={80}
											fill="#8884d8"
											dataKey="value"
										>
											{pieData.map((entry, index) => (
												<Cell
													key={`cell-${entry.name}`}
													fill={COLORS[index % COLORS.length]}
												/>
											))}
										</Pie>
										<Tooltip />
									</PieChart>
								</ResponsiveContainer>
							</CardContent>
						</Card>

						{/* Pie Chart - Daftar Ulang per Jurusan */}
						<Card>
							<CardHeader>
								<CardTitle>Perbandingan Daftar Ulang Tiap Jurusan</CardTitle>
							</CardHeader>
							<CardContent className="px-1">
								<ResponsiveContainer width="100%" height={300}>
									<PieChart>
										<Pie
											data={pieDuData}
											cx="50%"
											cy="50%"
											labelLine={false}
											label={({ name, percent }) =>
												`${name} ${(percent * 100).toFixed(0)}%`
											}
											outerRadius={80}
											fill="#8884d8"
											dataKey="value"
										>
											{pieDuData.map((entry, index) => (
												<Cell
													key={`cell-du-${entry.name}`}
													fill={COLORS[index % COLORS.length]}
												/>
											))}
										</Pie>
										<Tooltip />
									</PieChart>
								</ResponsiveContainer>
							</CardContent>
						</Card>
					</div>
				</section>

				{/* Analisis Tren Waktu */}
				<section>
					<h3 className="mb-4 font-medium text-lg">Analisis Tren Waktu</h3>
					<div className="gap-4 grid md:grid-cols-2">
						{/* Year Comparison - Pendaftar */}
						<Card>
							<CardHeader>
								<CardTitle>
									Perbandingan Pendaftar Perbulan dengan Periode Sebelumnya
								</CardTitle>
							</CardHeader>
							<CardContent className="px-1">
								<ResponsiveContainer width="100%" height={300}>
									<BarChart data={yearDiffData}>
										<CartesianGrid strokeDasharray="3 3" />
										<XAxis dataKey="name" />
										<YAxis />
										<Tooltip />
										<Legend />
										<Bar
											dataKey={String(tahun)}
											fill="rgba(54, 162, 235, 0.7)"
											name={`TA ${tahun}`}
										/>
										{lastYear && (
											<Bar
												dataKey={lastYear}
												fill="rgba(255, 99, 132, 0.7)"
												name={`TA ${lastYear}`}
											/>
										)}
									</BarChart>
								</ResponsiveContainer>
							</CardContent>
						</Card>

						{/* Year Comparison - Daftar Ulang */}
						<Card>
							<CardHeader>
								<CardTitle>
									Perbandingan Daftar Ulang Perbulan dengan Periode Sebelumnya
								</CardTitle>
							</CardHeader>
							<CardContent className="px-1">
								<ResponsiveContainer width="100%" height={300}>
									<BarChart data={yearDiffDuData}>
										<CartesianGrid strokeDasharray="3 3" />
										<XAxis dataKey="name" />
										<YAxis />
										<Tooltip />
										<Legend />
										<Bar
											dataKey={String(tahun)}
											fill="rgba(54, 162, 235, 0.7)"
											name={`TA ${tahun}`}
										/>
										{lastYear && (
											<Bar
												dataKey={lastYear}
												fill="rgba(255, 99, 132, 0.7)"
												name={`TA ${lastYear}`}
											/>
										)}
									</BarChart>
								</ResponsiveContainer>
							</CardContent>
						</Card>
					</div>
				</section>

				{/* Analisis Sekolah */}
				<section>
					<h3 className="mb-4 font-medium text-lg">Analisis Sekolah</h3>
					<div className="gap-4 grid md:grid-cols-2">
						{/* Top 10 Schools - Pendaftar Bar Chart */}
						<Card>
							<CardHeader>
								<CardTitle>Top 10 Sekolah Pendaftar</CardTitle>
							</CardHeader>
							<CardContent className="px-1">
								<ResponsiveContainer width="100%" height={300}>
									<BarChart data={topSchoolsData} layout="vertical">
										<CartesianGrid strokeDasharray="3 3" />
										<XAxis type="number" />
										<YAxis
											dataKey="name"
											type="category"
											width={150}
											tick={{ fontSize: 12 }}
										/>
										<Tooltip />
										<Bar dataKey="jumlah" fill="rgba(255, 159, 64, 0.9)" />
									</BarChart>
								</ResponsiveContainer>
							</CardContent>
						</Card>

						{/* Top 10 Schools - Daftar Ulang Bar Chart */}
						<Card>
							<CardHeader>
								<CardTitle>Top 10 Sekolah Daftar Ulang</CardTitle>
							</CardHeader>
							<CardContent className="px-1">
								<ResponsiveContainer width="100%" height={300}>
									<BarChart data={topSchoolsDuData} layout="vertical">
										<CartesianGrid strokeDasharray="3 3" />
										<XAxis type="number" />
										<YAxis
											dataKey="name"
											type="category"
											width={150}
											tick={{ fontSize: 12 }}
										/>
										<Tooltip />
										<Bar dataKey="jumlah" fill="rgba(255, 159, 64, 0.9)" />
									</BarChart>
								</ResponsiveContainer>
							</CardContent>
						</Card>
						{/* Pendaftar Per Sekolah Table */}
						<Card>
							<CardHeader className="flex flex-row justify-between items-center">
								<CardTitle>Top 10 Jumlah Pendaftar Per Sekolah</CardTitle>
								<ExportStatusDialog
									routeName="export.rekap-sekolah"
									params={{ tahun }}
									defaultStatus="semua"
									label="Export .xlsx"
									variant="outline"
									size="sm"
								/>
							</CardHeader>
							<CardContent className="px-1">
								{topSchoolsPendaftarCount &&
								topSchoolsPendaftarCount.length > 0 ? (
									<div className="border rounded-md overflow-x-auto">
										<table className="w-full text-sm text-left">
											<thead className="bg-muted text-muted-foreground text-xs uppercase">
												<tr>
													<th className="px-6 py-3">Nama Sekolah</th>
													<th className="px-6 py-3 text-right">Jumlah</th>
												</tr>
											</thead>
											<tbody className="divide-y divide-border">
												{topSchoolsPendaftarCount.map((sekolah) => (
													<tr
														key={sekolah.asal_sekolah}
														className="bg-card hover:bg-muted/50 transition-colors"
													>
														<td className="px-6 py-4 font-medium text-foreground">
															{sekolah.asal_sekolah}
														</td>
														<td className="px-6 py-4 font-semibold text-right">
															{sekolah.as_count}
														</td>
													</tr>
												))}
											</tbody>
										</table>
									</div>
								) : (
									<p className="text-muted-foreground">Belum ada peserta</p>
								)}
							</CardContent>
						</Card>

						{/* Daftar Ulang Per Sekolah Table */}
						<Card>
							<CardHeader>
								<CardTitle>Top 10 Jumlah Daftar Ulang Per Sekolah</CardTitle>
							</CardHeader>
							<CardContent className="px-1">
								{topSchoolsDaftarUlangCount &&
								topSchoolsDaftarUlangCount.length > 0 ? (
									<div className="border rounded-md overflow-x-auto">
										<table className="w-full text-sm text-left">
											<thead className="bg-muted text-muted-foreground text-xs uppercase">
												<tr>
													<th className="px-6 py-3">Nama Sekolah</th>
													<th className="px-6 py-3 text-right">Jumlah</th>
												</tr>
											</thead>
											<tbody className="divide-y divide-border">
												{topSchoolsDaftarUlangCount.map((sekolah) => (
													<tr
														key={sekolah.asal_sekolah}
														className="bg-card hover:bg-muted/50 transition-colors"
													>
														<td className="px-6 py-4 font-medium text-foreground">
															{sekolah.asal_sekolah}
														</td>
														<td className="px-6 py-4 font-semibold text-right">
															{sekolah.as_count}
														</td>
													</tr>
												))}
											</tbody>
										</table>
									</div>
								) : (
									<p className="text-muted-foreground">Belum ada peserta</p>
								)}
							</CardContent>
						</Card>
					</div>
				</section>

				{/* Analisis Asal Daerah */}
				<section>
					<h3 className="mb-4 font-medium text-lg">Analisis Asal Daerah</h3>
					<div className="gap-4 grid md:grid-cols-2">
						<Card>
							<CardHeader>
								<CardTitle>Top 10 Asal Daerah Pendaftar</CardTitle>
							</CardHeader>
							<CardContent className="px-1">
								{topDaerahChart.length > 0 ? (
									<ResponsiveContainer width="100%" height={320}>
										<BarChart data={topDaerahChart} layout="vertical">
											<CartesianGrid strokeDasharray="3 3" />
											<XAxis type="number" />
											<YAxis
												dataKey="name"
												type="category"
												width={200}
												tick={{ fontSize: 11 }}
											/>
											<Tooltip />
											<Bar dataKey="jumlah" fill="rgba(99, 102, 241, 0.85)" />
										</BarChart>
									</ResponsiveContainer>
								) : (
									<p className="text-muted-foreground">Belum ada data</p>
								)}
							</CardContent>
						</Card>

						<Card>
							<CardHeader>
								<CardTitle>Distribusi Asal Daerah Pendaftar</CardTitle>
							</CardHeader>
							<CardContent className="px-1">
								{topDaerahTable.length > 0 ? (
									<div className="border rounded-md overflow-x-auto">
										<table className="w-full text-sm text-left">
											<thead className="bg-muted text-muted-foreground text-xs uppercase">
												<tr>
													<th className="px-6 py-3">Kecamatan</th>
													<th className="px-6 py-3">Kabupaten/Kota</th>
													<th className="px-6 py-3 text-right">Jumlah</th>
													<th className="px-6 py-3 text-right">Persentase</th>
												</tr>
											</thead>
											<tbody className="divide-y divide-border">
												{topDaerahTable.map((row) => (
													<tr
														key={`${row.kecamatan}-${row.kabupaten_kota}`}
														className="bg-card hover:bg-muted/50 transition-colors"
													>
														<td className="px-6 py-4 font-medium text-foreground">
															{row.kecamatan}
														</td>
														<td className="px-6 py-4 text-muted-foreground">
															{row.kabupaten_kota}
														</td>
														<td className="px-6 py-4 font-semibold text-right">
															{row.as_count}
														</td>
														<td className="px-6 py-4 text-muted-foreground text-right">
															{formatPercent(row.as_count, totalPendaftarDaerah)}
														</td>
													</tr>
												))}
											</tbody>
										</table>
									</div>
								) : (
									<p className="text-muted-foreground">Belum ada data</p>
								)}
							</CardContent>
						</Card>
					</div>
				</section>

				{/* Analisis Umur Pendaftar */}
				<section>
					<h3 className="mb-4 font-medium text-lg">Analisis Umur Pendaftar</h3>
					<div className="gap-4 grid md:grid-cols-2 lg:grid-cols-4 mb-4">
						<StatsCard
							title="Rata-rata Umur"
							value={umurStats?.rata_rata ?? 0}
							icon={Cake}
							iconClassName="bg-violet-500"
						/>
						<StatsCard
							title="Umur Termuda"
							value={umurStats?.minimum ?? 0}
							icon={Cake}
							iconClassName="bg-pink-500"
						/>
						<StatsCard
							title="Umur Tertua"
							value={umurStats?.maksimum ?? 0}
							icon={Cake}
							iconClassName="bg-indigo-500"
						/>
						<StatsCard
							title="Total Pendaftar"
							value={totalPendaftar}
							icon={Users}
							iconClassName="bg-slate-500"
						/>
					</div>
					<Card>
						<CardHeader>
							<CardTitle>Distribusi Umur Pendaftar</CardTitle>
						</CardHeader>
						<CardContent className="px-1">
							{umurChartData.length > 0 ? (
								<ResponsiveContainer width="100%" height={320}>
									<BarChart data={umurChartData}>
										<CartesianGrid strokeDasharray="3 3" />
										<XAxis dataKey="name" />
										<YAxis allowDecimals={false} />
										<Tooltip />
										<Bar dataKey="jumlah" fill="rgba(168, 85, 247, 0.85)" />
									</BarChart>
								</ResponsiveContainer>
							) : (
								<p className="text-muted-foreground">Belum ada data</p>
							)}
						</CardContent>
					</Card>
				</section>
			</div>
		</>
	);
}

function StatsCard({
	title,
	value,
	icon: Icon,
	iconClassName,
}: {
	title: string;
	value: number;
	icon: React.ComponentType<{ className?: string }>;
	iconClassName?: string;
}) {
	return (
		<Card className="py-4">
			<div className="flex items-center px-4 gap-4">
				<div className={cn("p-3 rounded-lg shrink-0", iconClassName)}>
					<Icon className="w-6 h-6 text-white" />
				</div>
				<div>
					<div className="text-2xl font-bold leading-none">{value}</div>
					<div className="text-sm font-medium text-muted-foreground mt-1">
						{title}
					</div>
				</div>
			</div>
		</Card>
	);
}
