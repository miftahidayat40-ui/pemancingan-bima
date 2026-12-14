-- StarterPlayerScripts/BimaObbyClient.lua
-- Obby "Kolam Pemancingan Bima". Tempel sebagai LocalScript.

local Players = game:GetService("Players")
local ReplicatedStorage = game:GetService("ReplicatedStorage")
local RunService = game:GetService("RunService")

local pemain = Players.LocalPlayer
local playerGui = pemain:WaitForChild("PlayerGui")
local remote = ReplicatedStorage:WaitForChild("BimaObbyEvent")

local WARNA = {
	Latar = Color3.fromRGB(14, 59, 67),
	Teks = Color3.fromRGB(255, 253, 248),
	Lumut = Color3.fromRGB(183, 215, 124),
	Pelampung = Color3.fromRGB(232, 85, 61),
}

local function formatWaktu(detik)
	detik = math.max(0, detik or 0)
	local menit = math.floor(detik / 60)
	local sisaDetik = math.floor(detik % 60)
	local desimal = math.floor((detik % 1) * 100)

	return string.format("%02d:%02d.%02d", menit, sisaDetik, desimal)
end

-- =======================
-- HUD
-- =======================

local gui = Instance.new("ScreenGui")
gui.Name = "BimaObbyHUD"
gui.ResetOnSpawn = false
gui.Parent = playerGui

local panel = Instance.new("Frame")
panel.Name = "Panel"
panel.Size = UDim2.new(0, 460, 0, 130)
panel.Position = UDim2.new(0.5, 0, 0, 16)
panel.AnchorPoint = Vector2.new(0.5, 0)
panel.BackgroundColor3 = WARNA.Latar
panel.BackgroundTransparency = 0.15
panel.BorderSizePixel = 0
panel.Parent = gui

local sudut = Instance.new("UICorner")
sudut.CornerRadius = UDim.new(0, 16)
sudut.Parent = panel

local function buatLabel(nama, posisi, teks, ukuran, warna)
	local label = Instance.new("TextLabel")
	label.Name = nama
	label.Size = UDim2.new(1, -32, 0, ukuran)
	label.Position = posisi
	label.BackgroundTransparency = 1
	label.Font = Enum.Font.GothamBold
	label.Text = teks
	label.TextColor3 = warna or WARNA.Teks
	label.TextSize = 20
	label.TextXAlignment = Enum.TextXAlignment.Center
	label.Parent = panel

	return label
end

local judul = buatLabel("Judul", UDim2.new(0, 16, 0, 10), "OBBY PEMANCINGAN BIMA", 22, WARNA.Lumut)
judul.TextSize = 18

local stageLabel = buatLabel("Stage", UDim2.new(0, 16, 0, 38), "Checkpoint 0 / 6", 24)
local waktuLabel = buatLabel("Waktu", UDim2.new(0, 16, 0, 66), "00:00.00", 28, WARNA.Lumut)
local bestLabel = buatLabel("Terbaik", UDim2.new(0, 16, 0, 96), "Rekor: -", 18)

local infoLabel = buatLabel("Info", UDim2.new(0, 16, 0, 132), "", 18, WARNA.Pelampung)
infoLabel.TextWrapped = true
infoLabel.TextSize = 16
infoLabel.Visible = false
infoLabel.Parent = gui
infoLabel.Size = UDim2.new(0, 460, 0, 48)
infoLabel.Position = UDim2.new(0.5, 0, 0, 154)
infoLabel.AnchorPoint = Vector2.new(0.5, 0)

local infoToken = 0

local function tampilkanInfo(teks, warna)
	infoToken += 1
	local tokenSekarang = infoToken

	infoLabel.Text = teks
	infoLabel.TextColor3 = warna or WARNA.Teks
	infoLabel.Visible = true

	task.delay(2.5, function()
		if tokenSekarang == infoToken then
			infoLabel.Visible = false
		end
	end)
end

-- =======================
-- State
-- =======================

local stage = 0
local total = 6
local terbaik = nil
local detikBerjalan = 0
local berjalan = false

local leaderstats = pemain:WaitForChild("leaderstats", 5)
if leaderstats then
	local stageValue = leaderstats:FindFirstChild("Stage")
	local bestValue = leaderstats:FindFirstChild("BestTime")

	if stageValue then
		stage = stageValue.Value
	end

	if bestValue and bestValue.Value > 0 then
		terbaik = bestValue.Value
		bestLabel.Text = "Rekor: " .. formatWaktu(terbaik)
	end
end

stageLabel.Text = "Checkpoint " .. stage .. " / " .. total
tampilkanInfo("Sentuh checkpoint hijau untuk mulai. Hindari lantai merah!", WARNA.Lumut)

-- =======================
-- Event dari server
-- =======================

remote.OnClientEvent:Connect(function(aksi, a, b)
	if aksi == "siap" then
		total = a or total
		if type(b) == "number" and b > 0 then
			terbaik = b
			bestLabel.Text = "Rekor: " .. formatWaktu(terbaik)
		end
		stageLabel.Text = "Checkpoint " .. stage .. " / " .. total

	elseif aksi == "checkpoint" then
		stage = a or stage
		total = b or total
		berjalan = true
		stageLabel.Text = "Checkpoint " .. stage .. " / " .. total
		tampilkanInfo("Checkpoint " .. stage .. " tercapai!", WARNA.Lumut)

	elseif aksi == "respawn" then
		tampilkanInfo("Kamu jatuh! Kembali ke checkpoint " .. (a or stage), WARNA.Pelampung)

	elseif aksi == "belumSelesai" then
		tampilkanInfo("Selesaikan " .. (a or total) .. " checkpoint dulu sebelum finish!", WARNA.Pelampung)

	elseif aksi == "finish" then
		berjalan = false
		detikBerjalan = a or 0

		if type(b) == "number" then
			terbaik = b
		end

		waktuLabel.Text = formatWaktu(detikBerjalan)
		bestLabel.Text = "Rekor: " .. formatWaktu(terbaik or detikBerjalan)
		tampilkanInfo("Selesai! Waktu kamu: " .. formatWaktu(detikBerjalan), WARNA.Lumut)
	end
end)

RunService.RenderStepped:Connect(function(dt)
	if berjalan then
		detikBerjalan += dt
		waktuLabel.Text = formatWaktu(detikBerjalan)
	end
end)
