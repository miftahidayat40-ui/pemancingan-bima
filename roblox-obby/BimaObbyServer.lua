-- ServerScriptService/BimaObbyServer.lua
-- Obby "Kolam Pemancingan Bima". Tempel sebagai Script (bukan LocalScript).

local Players = game:GetService("Players")
local ReplicatedStorage = game:GetService("ReplicatedStorage")
local TweenService = game:GetService("TweenService")
local DataStoreService = game:GetService("DataStoreService")

local REMOTE_NAME = "BimaObbyEvent"
local DATASTORE_NAME = "BimaObbyBest_v1"
local TOTAL_CHECKPOINT = 6

local WARNINGS = {
	Checkpoint = Color3.fromRGB(127, 176, 105),
	Finish = Color3.fromRGB(232, 85, 61),
	Bahaya = Color3.fromRGB(180, 45, 45),
	Jembatan = Color3.fromRGB(243, 234, 215),
	Air = Color3.fromRGB(14, 59, 67),
}

local remote = ReplicatedStorage:FindFirstChild(REMOTE_NAME)
if not remote then
	remote = Instance.new("RemoteEvent")
	remote.Name = REMOTE_NAME
	remote.Parent = ReplicatedStorage
end

local store = DataStoreService:GetDataStore(DATASTORE_NAME)

local checkpointParts = {}
local mulai = {}
local stageSekarang = {}
local bestTime = {}

local function buatBagian(nama, posisi, ukuran, warna, opsi)
	opsi = opsi or {}

	local bagian = Instance.new("Part")
	bagian.Name = nama
	bagian.Size = ukuran
	bagian.Position = posisi
	bagian.Anchored = opsi.Anchored ~= false
	bagian.CanCollide = opsi.CanCollide ~= false
	bagian.Material = opsi.Material or Enum.Material.SmoothPlastic
	bagian.Color = warna
	bagian.Parent = workspace

	return bagian
end

local function pemainDari(hit)
	local karakter = hit.Parent
	if not karakter then
		return nil, nil
	end

	local pemain = Players:GetPlayerFromCharacter(karakter)
	if not pemain then
		return nil, nil
	end

	return pemain, karakter
end

local function kembalikanKeCheckpoint(pemain, karakter)
	local stage = stageSekarang[pemain] or 0
	local checkpoint = checkpointParts[stage] or checkpointParts[0]

	karakter.PrimaryPart = karakter:FindFirstChild("HumanoidRootPart") or karakter.PrimaryPart

	local tujuan = checkpoint.CFrame + Vector3.new(0, 4, 0)
	if karakter.PivotTo then
		karakter:PivotTo(tujuan)
	elseif karakter.PrimaryPart then
		karakter:SetPrimaryPartCFrame(tujuan)
	end

	remote:FireClient(pemain, "respawn", stage)
end

local function pasangCheckpoint(bagian, stage)
	bagian:SetAttribute("Stage", stage)
	checkpointParts[stage] = bagian

	bagian.Touched:Connect(function(hit)
		local pemain, karakter = pemainDari(hit)
		if not pemain or not karakter then
			return
		end

		local stageTerakhir = stageSekarang[pemain] or 0

		if stageTerakhir >= stage or stage > stageTerakhir + 1 then
			return
		end

		stageSekarang[pemain] = stage

		local leaderstats = pemain:FindFirstChild("leaderstats")
		local stageValue = leaderstats and leaderstats:FindFirstChild("Stage")
		if stageValue then
			stageValue.Value = stage
		end

		if stage == 1 then
			mulai[pemain] = os.clock()
		end

		remote:FireClient(pemain, "checkpoint", stage, TOTAL_CHECKPOINT)
	end)
end

local function pasangBahaya(bagian)
	bagian.Touched:Connect(function(hit)
		local pemain, karakter = pemainDari(hit)
		if pemain and karakter then
			kembalikanKeCheckpoint(pemain, karakter)
		end
	end)
end

-- =======================
-- Bangun map otomatis
-- =======================

local air = buatBagian("KolamBima_Air", Vector3.new(0, -6, -75), Vector3.new(90, 2, 220), WARNINGS.Air, {
	CanCollide = false,
	Material = Enum.Material.Water,
})
air.Transparency = 0.35

checkpointParts[0] = buatBagian("Start", Vector3.new(0, 0, 0), Vector3.new(24, 2, 24), WARNINGS.Jembatan)

local checkpoint1 = buatBagian("Checkpoint_1", Vector3.new(0, 0, -22), Vector3.new(12, 2, 12), WARNINGS.Checkpoint, { Material = Enum.Material.Neon })
pasangCheckpoint(checkpoint1, 1)

buatBagian("JembatanSempit", Vector3.new(0, 0, -33), Vector3.new(4, 1, 16), WARNINGS.Jembatan)

local checkpoint2 = buatBagian("Checkpoint_2", Vector3.new(0, 0, -44), Vector3.new(10, 2, 10), WARNINGS.Checkpoint, { Material = Enum.Material.Neon })
pasangCheckpoint(checkpoint2, 2)

local platformGerak = buatBagian("PlatformGerak", Vector3.new(0, 1, -55), Vector3.new(8, 1, 8), WARNINGS.Jembatan, { Material = Enum.Material.Wood })
local gerak = TweenService:Create(platformGerak, TweenInfo.new(3, Enum.EasingStyle.Sine, Enum.EasingDirection.InOut, -1, true, 0), {
	Position = Vector3.new(10, 1, -55),
})
gerak:Play()

local checkpoint3 = buatBagian("Checkpoint_3", Vector3.new(10, 0, -66), Vector3.new(12, 2, 12), WARNINGS.Checkpoint, { Material = Enum.Material.Neon })
pasangCheckpoint(checkpoint3, 3)

pasangBahaya(buatBagian("Bahaya_1", Vector3.new(4, -4, -55), Vector3.new(34, 1, 10), WARNINGS.Bahaya, { Material = Enum.Material.Neon }))
pasangBahaya(buatBagian("Bahaya_2", Vector3.new(5, -4, -77), Vector3.new(34, 1, 10), WARNINGS.Bahaya, { Material = Enum.Material.Neon }))
pasangBahaya(buatBagian("Bahaya_3", Vector3.new(0, -4, -99), Vector3.new(34, 1, 10), WARNINGS.Bahaya, { Material = Enum.Material.Neon }))
pasangBahaya(buatBagian("Bahaya_4", Vector3.new(0, -4, -121), Vector3.new(34, 1, 10), WARNINGS.Bahaya, { Material = Enum.Material.Neon }))

local checkpoint4 = buatBagian("Checkpoint_4", Vector3.new(0, 0, -88), Vector3.new(10, 2, 10), WARNINGS.Checkpoint, { Material = Enum.Material.Neon })
pasangCheckpoint(checkpoint4, 4)

for i = 1, 5 do
	buatBagian(
		"Tangga_" .. i,
		Vector3.new(0, -0.5 + (i * 0.8), -96 - (i * 2)),
		Vector3.new(8, 1, 3),
		WARNINGS.Jembatan
	)
end

local checkpoint5 = buatBagian("Checkpoint_5", Vector3.new(0, 3, -110), Vector3.new(12, 2, 12), WARNINGS.Checkpoint, { Material = Enum.Material.Neon })
pasangCheckpoint(checkpoint5, 5)

buatBagian("Zigzag_1", Vector3.new(-4, 3, -118), Vector3.new(6, 1, 5), WARNINGS.Jembatan)
buatBagian("Zigzag_2", Vector3.new(4, 3, -124), Vector3.new(6, 1, 5), WARNINGS.Jembatan)

local checkpoint6 = buatBagian("Checkpoint_6", Vector3.new(0, 3, -132), Vector3.new(10, 2, 10), WARNINGS.Checkpoint, { Material = Enum.Material.Neon })
pasangCheckpoint(checkpoint6, 6)

local finish = buatBagian("Finish", Vector3.new(0, 3, -154), Vector3.new(20, 2, 20), WARNINGS.Jembatan)
local finishPad = buatBagian("FinishPad", Vector3.new(0, 4.2, -154), Vector3.new(12, 0.4, 12), WARNINGS.Finish, { Material = Enum.Material.Neon })

finishPad.Touched:Connect(function(hit)
	local pemain, karakter = pemainDari(hit)
	if not pemain or not karakter then
		return
	end

	if (stageSekarang[pemain] or 0) < TOTAL_CHECKPOINT then
		remote:FireClient(pemain, "belumSelesai", TOTAL_CHECKPOINT)
		return
	end

	local detik = mulai[pemain] and (os.clock() - mulai[pemain]) or 0
	local userId = pemain.UserId
	local sebelumnya = bestTime[userId]

	if not sebelumnya or detik < sebelumnya then
		bestTime[userId] = detik

		local leaderstats = pemain:FindFirstChild("leaderstats")
		local bestValue = leaderstats and leaderstats:FindFirstChild("BestTime")
		if bestValue then
			bestValue.Value = detik
		end

		pcall(function()
			store:SetAsync(tostring(userId), detik)
		end)
	end

	remote:FireClient(pemain, "finish", detik, bestTime[userId])
end)

-- =======================
-- Data pemain
-- =======================

local function siapkanPemain(pemain)
	local leaderstats = Instance.new("Folder")
	leaderstats.Name = "leaderstats"
	leaderstats.Parent = pemain

	local stageValue = Instance.new("IntValue")
	stageValue.Name = "Stage"
	stageValue.Value = 0
	stageValue.Parent = leaderstats

	local bestValue = Instance.new("NumberValue")
	bestValue.Name = "BestTime"
	bestValue.Value = 0
	bestValue.Parent = leaderstats

	local userId = pemain.UserId
	local berhasil, tersimpan = pcall(function()
		return store:GetAsync(tostring(userId))
	end)

	if berhasil and type(tersimpan) == "number" then
		bestTime[userId] = tersimpan
		bestValue.Value = tersimpan
	end

	remote:FireClient(pemain, "siap", TOTAL_CHECKPOINT, tersimpan or 0)
end

Players.PlayerAdded:Connect(siapkanPemain)

Players.PlayerRemoving:Connect(function(pemain)
	mulai[pemain] = nil
	stageSekarang[pemain] = nil
end)

for _, pemain in ipairs(Players:GetPlayers()) do
	siapkanPemain(pemain)
end
