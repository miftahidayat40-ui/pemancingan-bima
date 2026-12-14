-- ServerScriptService/TPSServer.lua
-- Script. Semua logika tembakan/ammo/damage ada di server supaya aman dari exploit.

local Players = game:GetService("Players")
local ReplicatedStorage = game:GetService("ReplicatedStorage")

local Config = require(ReplicatedStorage:WaitForChild("TPSConfig"))

local remotes = ReplicatedStorage:FindFirstChild("TPSRemotes")
if not remotes then
	remotes = Instance.new("Folder")
	remotes.Name = "TPSRemotes"
	remotes.Parent = ReplicatedStorage
end

local function getEvent(name)
	local event = remotes:FindFirstChild(name)
	if not event then
		event = Instance.new("RemoteEvent")
		event.Name = name
		event.Parent = remotes
	end
	return event
end

local Fire = getEvent("Fire")
local Reload = getEvent("Reload")
local Aim = getEvent("Aim")
local State = getEvent("State")
local ShotFx = getEvent("ShotFx")
local Hitmarker = getEvent("Hitmarker")
local RequestState = getEvent("RequestState")

local playerState = {}

local function getState(player)
	local s = playerState[player]
	if not s then
		s = {
			ammo = Config.MagSize,
			reserve = Config.Reserve,
			reloading = false,
			aiming = false,
			lastShot = 0,
		}
		playerState[player] = s
	end
	return s
end

local function sendState(player)
	if not player or not player.Parent then return end
	local s = getState(player)
	State:FireClient(player, s.ammo, s.reserve, s.reloading, s.aiming)
end

local function award(player, kills, score)
	if not player or not player:IsA("Player") then return end
	local ls = player:FindFirstChild("leaderstats")
	if not ls then return end
	local k = ls:FindFirstChild("Kills")
	local sc = ls:FindFirstChild("Score")
	if k then k.Value = k.Value + kills end
	if sc then sc.Value = sc.Value + score end
end

local function awardByName(name, kills, score)
	if not name or name == "Enemy" then return end
	local player = Players:FindFirstChild(name)
	if player and player:IsA("Player") then award(player, kills, score) end
end

local function isFinite(n)
	return typeof(n) == "number" and n == n and math.abs(n) < 1e9
end

local function validVector(v)
	return typeof(v) == "Vector3" and isFinite(v.X) and isFinite(v.Y) and isFinite(v.Z)
end

local function findHitCharacter(instance)
	local current = instance
	while current and current ~= workspace do
		local humanoid = current:FindFirstChildOfClass("Humanoid")
		if humanoid then
			return current, humanoid
		end
		current = current.Parent
	end
	return nil, nil
end

Players.PlayerAdded:Connect(function(player)
	local ls = Instance.new("Folder")
	ls.Name = "leaderstats"
	ls.Parent = player

	local kills = Instance.new("IntValue")
	kills.Name = "Kills"
	kills.Value = 0
	kills.Parent = ls

	local deaths = Instance.new("IntValue")
	deaths.Name = "Deaths"
	deaths.Value = 0
	deaths.Parent = ls

	local score = Instance.new("IntValue")
	score.Name = "Score"
	score.Value = 0
	score.Parent = ls

	player.CharacterAdded:Connect(function(character)
		local humanoid = character:WaitForChild("Humanoid")
		humanoid.Died:Connect(function()
			awardByName(character:GetAttribute("LastAttacker"), 1, 100)
			deaths.Value = deaths.Value + 1
		end)
		task.defer(sendState, player)
	end)

	task.defer(sendState, player)
end)

Players.PlayerRemoving:Connect(function(player)
	playerState[player] = nil
end)

RequestState.OnServerEvent:Connect(function(player)
	sendState(player)
end)

Aim.OnServerEvent:Connect(function(player, aiming)
	if typeof(aiming) ~= "boolean" then return end
	getState(player).aiming = aiming
	sendState(player)
end)

Reload.OnServerEvent:Connect(function(player)
	local s = getState(player)
	if s.reloading or s.ammo >= Config.MagSize or s.reserve <= 0 then return end

	s.reloading = true
	sendState(player)

	task.wait(Config.ReloadTime)
	if not player.Parent then return end

	local need = Config.MagSize - s.ammo
	local take = math.min(need, s.reserve)
	s.ammo = s.ammo + take
	s.reserve = s.reserve - take
	s.reloading = false
	sendState(player)
end)

Fire.OnServerEvent:Connect(function(player, origin, direction)
	local character = player.Character
	local root = character and character:FindFirstChild("HumanoidRootPart")
	local humanoid = character and character:FindFirstChildOfClass("Humanoid")
	if not root or not humanoid or humanoid.Health <= 0 then return end

	local s = getState(player)
	if s.reloading or s.ammo <= 0 then return end

	local now = os.clock()
	if now - s.lastShot < Config.FireDelay then return end

	-- Client tidak dipercaya: origin/direction dibatasi dan origin tembakan dihitung server.
	if not validVector(origin) or not validVector(direction) then return end
	if (origin - root.Position).Magnitude > 15 then return end

	local magnitude = direction.Magnitude
	if magnitude < 0.5 or magnitude > 2 then return end
	local dir = direction.Unit

	if dir:Dot(root.CFrame.LookVector) < -0.35 then return end

	local spread = s.aiming and Config.AimSpread or Config.HipSpread
	dir = (dir + Vector3.new(
		(math.random() * 2 - 1) * spread,
		(math.random() * 2 - 1) * spread,
		(math.random() * 2 - 1) * spread
	)).Unit

	local fireOrigin = root.Position + root.CFrame:VectorToWorldSpace(Vector3.new(0.8, 0.65, -1.1))

	s.lastShot = now
	s.ammo = s.ammo - 1
	sendState(player)

	local params = RaycastParams.new()
	params.FilterType = Enum.RaycastFilterType.Exclude
	params.FilterDescendantsInstances = { character }

	local result = workspace:Raycast(fireOrigin, dir * Config.Range, params)
	local endPos = result and result.Position or (fireOrigin + dir * Config.Range)

	if result then
		local hitCharacter, hitHumanoid = findHitCharacter(result.Instance)
		if hitCharacter and hitCharacter ~= character and hitHumanoid and hitHumanoid.Health > 0 then
			local isHead = result.Instance.Name == "Head"
			local damage = Config.Damage * (isHead and Config.HeadshotMultiplier or 1)
			hitCharacter:SetAttribute("LastAttacker", player.Name)
			hitHumanoid:TakeDamage(damage)
			Hitmarker:FireClient(player, isHead)
		end
	end

	ShotFx:FireAllClients(player.Name, fireOrigin, endPos, result ~= nil)
end)
