-- StarterPlayer/StarterPlayerScripts/TPSClient.lua
-- LocalScript. Kamera TPS, input, gun visual, HUD, dan efek lokal.

local Players = game:GetService("Players")
local ReplicatedStorage = game:GetService("ReplicatedStorage")
local UserInputService = game:GetService("UserInputService")
local RunService = game:GetService("RunService")
local Debris = game:GetService("Debris")

local Config = require(ReplicatedStorage:WaitForChild("TPSConfig"))
local remotes = ReplicatedStorage:WaitForChild("TPSRemotes")
local Fire = remotes:WaitForChild("Fire")
local Reload = remotes:WaitForChild("Reload")
local Aim = remotes:WaitForChild("Aim")
local StateEvent = remotes:WaitForChild("State")
local ShotFx = remotes:WaitForChild("ShotFx")
local Hitmarker = remotes:WaitForChild("Hitmarker")
local RequestState = remotes:WaitForChild("RequestState")

local player = Players.LocalPlayer
local mouse = player:GetMouse()
local camera = workspace.CurrentCamera

local state = {
	ammo = Config.MagSize,
	reserve = Config.Reserve,
	reloading = false,
	aiming = false,
}

local firing = false
local lastShot = 0
local recoil = 0
local hitToken = 0
local gunModel = nil

local function make(class, properties)
	local object = Instance.new(class)
	for key, value in pairs(properties) do
		object[key] = value
	end
	return object
end

-- HUD dibuat otomatis; tidak perlu pasang ScreenGui manual.
local gui = make("ScreenGui", {
	Name = "TPSHud",
	ResetOnSpawn = false,
	IgnoreGuiInset = true,
})
gui.Parent = player:WaitForChild("PlayerGui")

local crosshair = make("Frame", {
	Name = "Crosshair",
	AnchorPoint = Vector2.new(0.5, 0.5),
	Position = UDim2.fromScale(0.5, 0.5),
	Size = UDim2.fromOffset(44, 44),
	BackgroundTransparency = 1,
})
crosshair.Parent = gui

local function crossBar(name, size)
	local bar = make("Frame", {
		Name = name,
		AnchorPoint = Vector2.new(0.5, 0.5),
		Size = UDim2.fromOffset(size.X, size.Y),
		BackgroundColor3 = Color3.fromRGB(255, 255, 255),
		BorderSizePixel = 0,
	})
	bar.Parent = crosshair
	return bar
end

local bars = {
	top = crossBar("Top", Vector2.new(2, 8)),
	bottom = crossBar("Bottom", Vector2.new(2, 8)),
	left = crossBar("Left", Vector2.new(8, 2)),
	right = crossBar("Right", Vector2.new(8, 2)),
}

local function setCrosshairGap(gap)
	bars.top.Position = UDim2.fromOffset(0, -gap - 4)
	bars.bottom.Position = UDim2.fromOffset(0, gap + 4)
	bars.left.Position = UDim2.fromOffset(-gap - 4, 0)
	bars.right.Position = UDim2.fromOffset(gap + 4, 0)
end

local function textLabel(name, text, position, size, alignment, textSize)
	return make("TextLabel", {
		Name = name,
		Text = text,
		Position = position,
		Size = size,
		BackgroundTransparency = 1,
		TextColor3 = Color3.fromRGB(255, 255, 255),
		TextStrokeColor3 = Color3.fromRGB(0, 0, 0),
		TextStrokeTransparency = 0.55,
		Font = Enum.Font.GothicBold,
		TextSize = textSize or 18,
		TextXAlignment = alignment or Enum.TextXAlignment.Left,
		Parent = gui,
	})
end

local ammoLabel = textLabel("Ammo", "30 / 120", UDim2.new(1, -24, 1, -54), UDim2.new(0, 220, 0, 30), Enum.TextXAlignment.Right)
local healthLabel = textLabel("Health", "HP 100", UDim2.new(0, 24, 1, -54), UDim2.new(0, 220, 0, 30))
local scoreLabel = textLabel("Score", "Kills 0", UDim2.new(0.5, 0, 0, 18), UDim2.new(0, 220, 0, 30), Enum.TextXAlignment.Center)
scoreLabel.AnchorPoint = Vector2.new(0.5, 0)

local reloadLabel = textLabel("Reload", "", UDim2.fromScale(0.5, 0.78), UDim2.fromOffset(260, 32), Enum.TextXAlignment.Center)
reloadLabel.AnchorPoint = Vector2.new(0.5, 0.5)
reloadLabel.TextColor3 = Color3.fromRGB(255, 210, 120)

local tipLabel = textLabel("Tip", "Klik: tembak  -  R: reload  -  Kanan: aim", UDim2.new(0, 24, 0, 18), UDim2.new(0, 380, 0, 28), Enum.TextXAlignment.Left, 14)
tipLabel.TextTransparency = 0.35

local hitLabel = textLabel("Hit", "", UDim2.fromScale(0.5, 0.5), UDim2.fromOffset(50, 50), Enum.TextXAlignment.Center, 30)
hitLabel.AnchorPoint = Vector2.new(0.5, 0.5)
hitLabel.TextColor3 = Color3.fromRGB(255, 120, 120)
hitLabel.Visible = false

local function updateHud()
	ammoLabel.Text = string.format("%d / %d", state.ammo, state.reserve)
	ammoLabel.TextColor3 = state.ammo == 0 and Color3.fromRGB(255, 100, 100) or Color3.fromRGB(255, 255, 255)
	reloadLabel.Text = state.reloading and "Reloading..." or ""
	setCrosshairGap(state.aiming and 3 or 7)
end

updateHud()

StateEvent.OnClientEvent:Connect(function(ammo, reserve, reloading, aiming)
	state.ammo = ammo
	state.reserve = reserve
	state.reloading = reloading
	state.aiming = aiming
	updateHud()
end)

RequestState:FireServer()

Hitmarker.OnClientEvent:Connect(function(isHead)
	hitToken = hitToken + 1
	local token = hitToken
	hitLabel.Text = isHead and "*" or "x"
	hitLabel.Visible = true
	task.delay(0.12, function()
		if token == hitToken then hitLabel.Visible = false end
	end)
end)

ShotFx.OnClientEvent:Connect(function(_, origin, endPos, didHit)
	if typeof(origin) ~= "Vector3" or typeof(endPos) ~= "Vector3" then return end
	local delta = endPos - origin
	local length = delta.Magnitude
	if length < 0.1 then return end

	local tracer = make("Part", {
		Name = "Tracer",
		Size = Vector3.new(0.06, 0.06, length),
		CFrame = CFrame.new(origin + delta * 0.5, endPos),
		Color3 = didHit and Color3.fromRGB(255, 130, 100) or Color3.fromRGB(255, 230, 150),
		Material = Enum.Material.Neon,
		Transparency = 0.15,
		CanCollide = false,
		Parent = workspace,
	})
	Debris:AddItem(tracer, 0.07)

	local flash = make("Part", {
		Name = "MuzzleFlash",
		Shape = Enum.PartType.Ball,
		Size = Vector3.new(0.7, 0.7, 0.7),
		CFrame = CFrame.new(origin),
		Color3 = Color3.fromRGB(255, 235, 160),
		Material = Enum.Material.Neon,
		Transparency = 0.3,
		CanCollide = false,
		Parent = workspace,
	})
	Debris:AddItem(flash, 0.05)
end)

local function createGun(character)
	if gunModel and gunModel.Parent == character then return end

	-- Attache ke HumanoidRootPart, bukan ke lengan, supaya posisinya pasti dan tidak
	-- tergantung orientasi R6/R15.
	local rootPart = character:FindFirstChild("HumanoidRootPart")
	if not rootPart then return end

	local model = Instance.new("Model")
	model.Name = "TPSGun"

	local root = make("Part", {
		Name = "GunRoot",
		Size = Vector3.new(0.45, 0.45, 0.45),
		Transparency = 1,
		CanCollide = false,
		Parent = model,
	})
	model.PrimaryPart = root
	model.Parent = character

	local function piece(name, size, offset, color)
		local part = make("Part", {
			Name = name,
			Size = size,
			Color3 = color,
			Material = Enum.Material.Metal,
			CanCollide = false,
			Parent = model,
		})
		part.CFrame = root.CFrame * offset
		local weld = Instance.new("WeldConstraint")
		weld.Part0 = root
		weld.Part1 = part
		weld.Parent = root
	end

	piece("Receiver", Vector3.new(0.55, 0.55, 1.4), CFrame.new(0, 0, -0.2), Color3.fromRGB(45, 48, 55))
	piece("Barrel", Vector3.new(0.18, 0.18, 1.3), CFrame.new(0, 0.05, -1.2), Color3.fromRGB(25, 27, 32))
	piece("Grip", Vector3.new(0.3, 0.7, 0.35), CFrame.new(0, -0.45, 0.25) * CFrame.Angles(math.rad(-20), 0, 0), Color3.fromRGB(30, 32, 38))
	piece("Stock", Vector3.new(0.4, 0.4, 0.7), CFrame.new(0, 0, 0.55), Color3.fromRGB(35, 38, 44))

	local motor = Instance.new("Motor6D")
	motor.Part0 = rootPart
	motor.Part1 = root
	motor.C0 = Config.GunOffset
	motor.C1 = CFrame.new()
	motor.Parent = rootPart

	gunModel = model
end

local function onCharacter(character)
	gunModel = nil
	character:WaitForChild("HumanoidRootPart")
	task.wait(0.15)
	createGun(character)
end

player.CharacterAdded:Connect(onCharacter)
if player.Character then onCharacter(player.Character) end

task.spawn(function()
	local ls = player:WaitForChild("leaderstats", 10)
	local kills = ls and ls:FindFirstChild("Kills")
	if kills then
		local function refresh() scoreLabel.Text = "Kills " .. kills.Value end
		refresh()
		kills.Changed:Connect(refresh)
	end
end)

local function getAim()
	local character = player.Character
	local root = character and character:FindFirstChild("HumanoidRootPart")
	if not root then return Vector3.new(), Vector3.new(0, 0, -1) end

	local ray = camera:ViewportPointToRay(mouse.X, mouse.Y)
	local params = RaycastParams.new()
	params.FilterType = Enum.RaycastFilterType.Exclude
	params.FilterDescendantsInstances = { character }

	local hit = workspace:Raycast(ray.Origin, ray.Direction * Config.Range, params)
	local target = hit and hit.Position or (ray.Origin + ray.Direction * Config.Range)

	local origin = root.Position + Vector3.new(0, 1.2, 0)
	local direction = (target - origin).Unit

	local flat = Vector3.new(direction.X, 0, direction.Z)
	if flat.Magnitude > 0.01 then
		root.CFrame = CFrame.new(root.Position, root.Position + flat)
	end

	return origin, direction
end

local function tryFire()
	if state.reloading then return end
	if state.ammo <= 0 then
		Reload:FireServer()
		return
	end

	local now = os.clock()
	if now - lastShot < Config.FireDelay then return end
	lastShot = now

	state.ammo = math.max(0, state.ammo - 1)
	updateHud()
	recoil = recoil + Config.RecoilKick

	local origin, direction = getAim()
	Fire:FireServer(origin, direction)
end

local function updateCamera(dt)
	local character = player.Character
	local root = character and character:FindFirstChild("HumanoidRootPart")
	if not root then return end

	local distance = state.aiming and Config.AimDistance or Config.HipDistance
	local height = state.aiming and Config.AimHeight or Config.HipHeight
	local side = state.aiming and Config.AimSide or Config.HipSide

	local look = root.CFrame.LookVector
	local flat = Vector3.new(look.X, 0, look.Z)
	if flat.Magnitude < 0.01 then flat = Vector3.new(0, 0, -1) end
	flat = flat.Unit
	local right = flat:Cross(Vector3.new(0, 1, 0)).Unit

	local focus = root.Position + Vector3.new(0, Config.CameraHeight, 0)
	local desiredPosition = focus - flat * distance + right * side + Vector3.new(0, height, 0)
	local desiredCFrame = CFrame.new(desiredPosition, focus) * CFrame.Angles(recoil, 0, 0)

	local alpha = 1 - math.exp(-Config.CameraSmooth * dt)
	camera.CFrame = camera.CFrame:Lerp(desiredCFrame, alpha)

	local targetFov = state.aiming and Config.AimFOV or Config.HipFOV
	camera.FieldOfView = camera.FieldOfView + (targetFov - camera.FieldOfView) * alpha
end

UserInputService.InputBegan:Connect(function(input, gameProcessed)
	if gameProcessed then return end

	if input.UserInputType == Enum.UserInputType.MouseButton1 then
		firing = true
		tryFire()
	elseif input.UserInputType == Enum.UserInputType.MouseButton2 then
		state.aiming = true
		Aim:FireServer(true)
		updateHud()
	elseif input.KeyCode == Enum.KeyCode.R then
		Reload:FireServer()
	end
end)

UserInputService.InputEnded:Connect(function(input)
	if input.UserInputType == Enum.UserInputType.MouseButton1 then
		firing = false
	elseif input.UserInputType == Enum.UserInputType.MouseButton2 then
		state.aiming = false
		Aim:FireServer(false)
		updateHud()
	end
end)

RunService.RenderStepped:Connect(function(dt)
	local character = player.Character
	local humanoid = character and character:FindFirstChildOfClass("Humanoid")
	if humanoid then
		healthLabel.Text = "HP " .. math.ceil(humanoid.Health)
	end

	if firing then tryFire() end

	recoil = recoil * math.exp(-Config.RecoilDecay * dt)
	updateCamera(dt)
end)
