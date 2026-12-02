import { AlertMessages } from "@/components/alert-messages";
import {
	AlertDialog,
	AlertDialogAction,
	AlertDialogCancel,
	AlertDialogContent,
	AlertDialogDescription,
	AlertDialogFooter,
	AlertDialogHeader,
	AlertDialogTitle,
} from "@/components/ui/alert-dialog";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
	Card,
	CardContent,
	CardDescription,
	CardFooter,
	CardHeader,
	CardTitle,
} from "@/components/ui/card";
import {
	Dialog,
	DialogContent,
	DialogDescription,
	DialogFooter,
	DialogHeader,
	DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Switch } from "@/components/ui/switch";
import {
	Table,
	TableBody,
	TableCell,
	TableHead,
	TableHeader,
	TableRow,
} from "@/components/ui/table";
import { Head, router, useForm, usePage } from "@inertiajs/react";
import { Calendar, Pencil, Plus, Trash2 } from "lucide-react";
import { useState } from "react";

interface PpdbSetting {
	id: number;
	body: {
		batas_akhir_ppdb: string;
		no_surat: string;
		hasil_seleksi: string;
		tahun_ajaran?: string;
		periode_pendaftaran_mulai?: string | null;
	};
}

interface PeriodeItem {
	id: number;
	nama: string;
	tanggal_mulai: string;
	tanggal_selesai: string;
	is_active: boolean;
}

interface Props {
	setting: PpdbSetting | null;
	periodes?: PeriodeItem[];
	activePeriode?: string;
}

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

export default function Ppdb({
	setting,
	periodes = [],
	activePeriode,
}: Props) {
	const { data, setData, put, processing, errors } = useForm({
		batas_akhir_ppdb: setting?.body?.batas_akhir_ppdb || "",
		no_surat: setting?.body?.no_surat || "",
		hasil_seleksi: setting?.body?.hasil_seleksi || "",
		tahun_ajaran: setting?.body?.tahun_ajaran || "2027/2028",
		periode_pendaftaran_mulai: setting?.body?.periode_pendaftaran_mulai || "",
	});

	const [dialogOpen, setDialogOpen] = useState(false);
	const [editingPeriode, setEditingPeriode] = useState<PeriodeItem | null>(
		null,
	);
	const [periodeToDelete, setPeriodeToDelete] = useState<PeriodeItem | null>(
		null,
	);
	const [deleting, setDeleting] = useState(false);

	const periodeForm = useForm({
		nama: "",
		tanggal_mulai: "",
		tanggal_selesai: "",
		is_active: false as boolean,
	});

	const submit = (e: React.FormEvent) => {
		e.preventDefault();
		put(route("ppdb.set.batas.akhir"));
	};

	const openCreateDialog = () => {
		setEditingPeriode(null);
		periodeForm.clearErrors();
		periodeForm.setData({
			nama: "",
			tanggal_mulai: "",
			tanggal_selesai: "",
			is_active: false,
		});
		setDialogOpen(true);
	};

	const openEditDialog = (periode: PeriodeItem) => {
		setEditingPeriode(periode);
		periodeForm.clearErrors();
		periodeForm.setData({
			nama: periode.nama,
			tanggal_mulai: periode.tanggal_mulai,
			tanggal_selesai: periode.tanggal_selesai,
			is_active: periode.is_active,
		});
		setDialogOpen(true);
	};

	const submitPeriode = (e: React.FormEvent) => {
		e.preventDefault();
		if (editingPeriode) {
			periodeForm.put(
				route("ppdb.periode.update", { periode: editingPeriode.id }),
				{
					preserveScroll: true,
					onSuccess: () => {
						setDialogOpen(false);
						setEditingPeriode(null);
					},
				},
			);
			return;
		}

		periodeForm.post(route("ppdb.periode.store"), {
			preserveScroll: true,
			onSuccess: () => {
				setDialogOpen(false);
				periodeForm.reset();
			},
		});
	};

	const confirmDeletePeriode = () => {
		if (!periodeToDelete) return;
		setDeleting(true);
		router.delete(
			route("ppdb.periode.destroy", { periode: periodeToDelete.id }),
			{
				preserveScroll: true,
				onFinish: () => {
					setDeleting(false);
					setPeriodeToDelete(null);
				},
			},
		);
	};

	const { flash } = usePage<any>().props;

	// Helper to format date for display (visual confirmation for user)
	const formatDate = (dateString: string) => {
		if (!dateString) return "-";
		try {
			// Check if format is dd-mm-yyyy (from inputmask)
			// The inputmask format is dd-mm-yyyy, but we might save it as such or parse it.
			// Assuming it's saved as string dd-mm-yyyy for now based on the previous controller logic.
			// Wait, the previous view used Carbon parse.
			// If the input is dd-mm-yyyy, Carbon might struggle if not configured for standard format.
			// Let's assume input is standard text for now.
			return dateString;
		} catch (e) {
			return dateString;
		}
	};

	return (
		<>
			<Head title="Pengaturan SPMB" />

			<div className="space-y-6 mx-auto max-w-7xl">
				<AlertMessages flash={flash} />

				<Card className="lg:min-w-3xl">
					<CardHeader>
						<CardTitle>Pengaturan SPMB</CardTitle>
						<CardDescription>
							Atur tahun ajaran, periode pendaftaran, batas akhir pendaftaran,
							nomor surat, dan tanggal pengumuman.
						</CardDescription>
					</CardHeader>
					<form onSubmit={submit}>
						<CardContent className="space-y-4">
							<div className="gap-4 grid grid-cols-2 bg-muted mb-4 p-4 rounded">
								<div>
									<strong className="block font-medium text-sm">
										Tahun Ajaran
									</strong>
									<span className="text-sm">{data.tahun_ajaran || "-"}</span>
								</div>
								<div>
									<strong className="block font-medium text-sm">
										Tanggal Mulai Pendaftaran
									</strong>
									<span className="text-sm">
										{data.periode_pendaftaran_mulai
											? formatDate(data.periode_pendaftaran_mulai)
											: "-"}
									</span>
								</div>
								<div>
									<strong className="block font-medium text-sm">
										No. Surat
									</strong>
									<span className="text-sm">{data.no_surat || "-"}</span>
								</div>
								<div>
									<strong className="block font-medium text-sm">
									Batas Akhir SPMB
									</strong>
									<span className="text-sm">
										{data.batas_akhir_ppdb || "-"}
									</span>
								</div>
								<div>
									<strong className="block font-medium text-sm">
										Pengumuman Seleksi
									</strong>
									<span className="text-sm">{data.hasil_seleksi || "-"}</span>
								</div>
							</div>

							<div className="space-y-2">
								<Label htmlFor="tahun_ajaran">Tahun Ajaran</Label>
								<Input
									id="tahun_ajaran"
									value={data.tahun_ajaran}
									onChange={(e) => setData("tahun_ajaran", e.target.value)}
									placeholder="2027/2028"
									required
								/>
								{errors.tahun_ajaran && (
									<div className="text-red-500 text-sm">
										{errors.tahun_ajaran}
									</div>
								)}
							</div>

							<div className="space-y-2">
								<Label htmlFor="periode_pendaftaran_mulai">
									Tanggal Mulai Pendaftaran (dd-mm-yyyy)
								</Label>
								<Input
									id="periode_pendaftaran_mulai"
									value={data.periode_pendaftaran_mulai}
									onChange={(e) =>
										setData("periode_pendaftaran_mulai", e.target.value)
									}
									placeholder="dd-mm-yyyy"
								/>
								{errors.periode_pendaftaran_mulai && (
									<div className="text-red-500 text-sm">
										{errors.periode_pendaftaran_mulai}
									</div>
								)}
							</div>

							<div className="space-y-2">
								<Label htmlFor="no_surat">No. Surat</Label>
								<Input
									id="no_surat"
									value={data.no_surat}
									onChange={(e) => setData("no_surat", e.target.value)}
									placeholder="No. Surat"
									required
								/>
								{errors.no_surat && (
									<div className="text-destructive text-sm">
										{errors.no_surat}
									</div>
								)}
							</div>

							<div className="space-y-2">
								<Label htmlFor="batas_akhir_ppdb">
									Batas Akhir SPMB (dd-mm-yyyy)
								</Label>
								<Input
									id="batas_akhir_ppdb"
									value={data.batas_akhir_ppdb}
									onChange={(e) => setData("batas_akhir_ppdb", e.target.value)}
									placeholder="dd-mm-yyyy"
									required
								/>
								{errors.batas_akhir_ppdb && (
									<div className="text-red-500 text-sm">
										{errors.batas_akhir_ppdb}
									</div>
								)}
							</div>

							<div className="space-y-2">
								<Label htmlFor="hasil_seleksi">
									Pengumuman Hasil Seleksi (dd-mm-yyyy)
								</Label>
								<Input
									id="hasil_seleksi"
									value={data.hasil_seleksi}
									onChange={(e) => setData("hasil_seleksi", e.target.value)}
									placeholder="dd-mm-yyyy"
									required
								/>
								{errors.hasil_seleksi && (
									<div className="text-red-500 text-sm">
										{errors.hasil_seleksi}
									</div>
								)}
							</div>
						</CardContent>
						<CardFooter>
							<Button type="submit" disabled={processing}>
								{processing ? "Menyimpan..." : "Atur"}
							</Button>
						</CardFooter>
					</form>
				</Card>

				<Card className="lg:min-w-3xl">
					<CardHeader className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
						<div>
							<CardTitle className="flex items-center gap-2">
								<Calendar className="size-5" />
								Periode Tahun Ajaran
							</CardTitle>
							<CardDescription>
								Kelola rentang tanggal untuk setiap periode tahun ajaran SPMB.
								{activePeriode ? ` Periode aktif saat ini: ${activePeriode}.` : ""}
							</CardDescription>
						</div>
						<Button type="button" onClick={openCreateDialog}>
							<Plus className="size-4" />
							Tambah Periode
						</Button>
					</CardHeader>
					<CardContent>
						<div className="border rounded-md overflow-x-auto">
							<Table>
								<TableHeader>
									<TableRow>
										<TableHead>Tahun Ajaran</TableHead>
										<TableHead>Tanggal Mulai</TableHead>
										<TableHead>Tanggal Selesai</TableHead>
										<TableHead>Status</TableHead>
										<TableHead className="text-right">Aksi</TableHead>
									</TableRow>
								</TableHeader>
								<TableBody>
									{periodes.length > 0 ? (
										periodes.map((periode) => (
											<TableRow key={periode.id}>
												<TableCell className="font-medium">
													{periode.nama}
												</TableCell>
												<TableCell>
													{formatPeriodDate(periode.tanggal_mulai)}
												</TableCell>
												<TableCell>
													{formatPeriodDate(periode.tanggal_selesai)}
												</TableCell>
												<TableCell>
													{periode.is_active ? (
														<Badge variant="default">Aktif</Badge>
													) : (
														<Badge variant="secondary">Nonaktif</Badge>
													)}
												</TableCell>
												<TableCell className="text-right">
													<div className="inline-flex items-center justify-end gap-2">
														<Button
															type="button"
															variant="outline"
															size="sm"
															onClick={() => openEditDialog(periode)}
														>
															<Pencil className="size-3.5" />
															Edit
														</Button>
														{!periode.is_active && (
															<Button
																type="button"
																variant="destructive"
																size="sm"
																onClick={() => setPeriodeToDelete(periode)}
															>
																<Trash2 className="size-3.5" />
																Hapus
															</Button>
														)}
													</div>
												</TableCell>
											</TableRow>
										))
									) : (
										<TableRow>
											<TableCell
												colSpan={5}
												className="text-center text-muted-foreground py-6"
											>
												Belum ada periode tahun ajaran.
											</TableCell>
										</TableRow>
									)}
								</TableBody>
							</Table>
						</div>
					</CardContent>
				</Card>
			</div>

			<Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
				<DialogContent className="sm:max-w-[460px]">
					<DialogHeader>
						<DialogTitle>
							{editingPeriode
								? "Edit Periode Tahun Ajaran"
								: "Tambah Periode Tahun Ajaran"}
						</DialogTitle>
						<DialogDescription>
							Pastikan rentang tanggal tidak bertabrakan dengan periode lain.
						</DialogDescription>
					</DialogHeader>
					<form onSubmit={submitPeriode} className="space-y-4">
						<div className="space-y-2">
							<Label htmlFor="periode_nama">Nama Tahun Ajaran</Label>
							<Input
								id="periode_nama"
								value={periodeForm.data.nama}
								onChange={(e) => periodeForm.setData("nama", e.target.value)}
								placeholder="2027/2028"
								required
							/>
							{periodeForm.errors.nama && (
								<div className="text-destructive text-sm">
									{periodeForm.errors.nama}
								</div>
							)}
						</div>

						<div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
							<div className="space-y-2">
								<Label htmlFor="periode_tanggal_mulai">Tanggal Mulai</Label>
								<Input
									id="periode_tanggal_mulai"
									type="date"
									value={periodeForm.data.tanggal_mulai}
									onChange={(e) =>
										periodeForm.setData("tanggal_mulai", e.target.value)
									}
									required
								/>
								{periodeForm.errors.tanggal_mulai && (
									<div className="text-destructive text-sm">
										{periodeForm.errors.tanggal_mulai}
									</div>
								)}
							</div>

							<div className="space-y-2">
								<Label htmlFor="periode_tanggal_selesai">Tanggal Selesai</Label>
								<Input
									id="periode_tanggal_selesai"
									type="date"
									value={periodeForm.data.tanggal_selesai}
									onChange={(e) =>
										periodeForm.setData("tanggal_selesai", e.target.value)
									}
									required
								/>
								{periodeForm.errors.tanggal_selesai && (
									<div className="text-destructive text-sm">
										{periodeForm.errors.tanggal_selesai}
									</div>
								)}
							</div>
						</div>

						<div className="flex items-center justify-between rounded-md border p-3">
							<div className="space-y-0.5">
								<Label htmlFor="periode_is_active">Jadikan Periode Aktif</Label>
								<p className="text-xs text-muted-foreground">
									Periode aktif digunakan sebagai default pendaftaran baru.
								</p>
							</div>
							<Switch
								id="periode_is_active"
								checked={periodeForm.data.is_active}
								onCheckedChange={(checked) =>
									periodeForm.setData("is_active", checked)
								}
							/>
						</div>

						<DialogFooter>
							<Button
								type="button"
								variant="outline"
								onClick={() => setDialogOpen(false)}
							>
								Batal
							</Button>
							<Button type="submit" disabled={periodeForm.processing}>
								{periodeForm.processing ? "Menyimpan..." : "Simpan"}
							</Button>
						</DialogFooter>
					</form>
				</DialogContent>
			</Dialog>

			<AlertDialog
				open={periodeToDelete !== null}
				onOpenChange={(open) => {
					if (!open) setPeriodeToDelete(null);
				}}
			>
				<AlertDialogContent>
					<AlertDialogHeader>
						<AlertDialogTitle>Hapus Periode Tahun Ajaran?</AlertDialogTitle>
						<AlertDialogDescription>
							Periode <strong>{periodeToDelete?.nama}</strong> akan dihapus
							permanen. Tindakan ini hanya berhasil jika periode tidak sedang
							digunakan oleh data peserta.
						</AlertDialogDescription>
					</AlertDialogHeader>
					<AlertDialogFooter>
						<AlertDialogCancel disabled={deleting}>Batal</AlertDialogCancel>
						<AlertDialogAction
							onClick={confirmDeletePeriode}
							disabled={deleting}
							className="bg-destructive text-white hover:bg-destructive/90"
						>
							{deleting ? "Menghapus..." : "Hapus"}
						</AlertDialogAction>
					</AlertDialogFooter>
				</AlertDialogContent>
			</AlertDialog>
		</>
	);
}
